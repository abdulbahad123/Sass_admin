<?php

namespace App\Services;

use App\Models\Agency;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PDO;
use RuntimeException;
use Throwable;

class DatabaseProvisioningService
{
    /**
     * Cache working database credentials per tenant database (dbName => ['user' => string, 'pass' => string])
     */
    protected array $workingCredentials = [];

    /**
     * Normalize an agency slug/name for MySQL database naming.
     */
    public static function normalizeAgencySlug(Agency $agency): string
    {
        $rawAgencyName = !empty($agency->slug) ? $agency->slug : ($agency->name ?? 'agency');
        $cleanAgencyName = preg_replace('/\.(in|com|org|net|co\.in|top|dev)$/i', '', strtolower(trim((string) $rawAgencyName)));
        $cleanAgencyName = preg_replace('/^(www|app|checkout|launchshop)\./i', '', (string) $cleanAgencyName);
        $cleanAgencySlug = str_replace('-', '_', Str::slug((string) $cleanAgencyName));
        $cleanAgencySlug = preg_replace('/[^a-z0-9_]/', '', (string) $cleanAgencySlug);

        return $cleanAgencySlug !== '' ? $cleanAgencySlug : 'agency';
    }

    /**
     * Normalize a product slug into the short DB suffix used for tenant databases.
     */
    public static function normalizeProductSuffix(string $productSlug): string
    {
        $slug = strtolower(trim($productSlug));
        $isWb = in_array($slug, ['website-builder', 'websitebuilder', 'webbuild'], true);
        $isWa = in_array($slug, ['whatsappbulk', 'whatsapp-bulk', 'whatsapp', 'whatautomation', 'whatsapp-automation'], true);

        return $isWa ? 'whatsapp' : ($isWb ? 'webbuild' : 'launchshop');
    }

    /**
     * Read a cPanel/provisioning setting from config (backed by .env).
     */
    protected static function cpanelConfig(string $key, mixed $default = null): mixed
    {
        $val = config("services.cpanel.{$key}");
        if ($val !== null && $val !== '') {
            return $val;
        }

        return $default;
    }

    /**
     * Resolve the active cPanel account username / database prefix dynamically from config/.env.
     */
    public static function resolveCpanelUser(): string
    {
        $configured = trim((string) self::cpanelConfig('user', ''));
        if ($configured !== '') {
            return $configured;
        }

        // Infer account prefix from configured DB_USERNAME or DB_DATABASE on cPanel (e.g. "saasreselling_saasadmin" -> "saasreselling")
        foreach ([config('database.connections.mysql.username'), config('database.connections.mysql.database')] as $candidate) {
            $candidate = trim((string) $candidate);
            if ($candidate === '' || in_array(strtolower($candidate), ['root', 'sass_admin', 'laravel', 'forge'], true)) {
                continue;
            }
            if (str_contains($candidate, '_')) {
                $prefix = substr($candidate, 0, strpos($candidate, '_'));
                if ($prefix !== '' && !in_array(strtolower($prefix), ['sass', 'nooryak_test'], true)) {
                    return $prefix;
                }
            }
        }

        return '';
    }

    /**
     * Prefix a database/object name with `<CPANEL_USER>_` and clamp to MySQL's 64-character limit.
     */
    public static function prefixDatabaseName(string $suffix, ?string $cpanelUser = null): string
    {
        $prefix = $cpanelUser ?? self::resolveCpanelUser();
        $cleanSuffix = ltrim($suffix, '_');
        if ($prefix !== '' && str_starts_with($cleanSuffix, $prefix . '_')) {
            $full = $cleanSuffix;
        } else {
            $full = $prefix !== '' ? "{$prefix}_{$cleanSuffix}" : $cleanSuffix;
        }

        if (strlen($full) <= 63) {
            return $full;
        }

        $hash = substr(md5($full), 0, 4);
        return substr($full, 0, 58) . '_' . $hash;
    }

    /**
     * Build the deterministic tenant database name for an agency + product pair (<= 63 chars).
     */
    public static function buildAgencyProductDbName(Agency $agency, string $productSlug): string
    {
        $cpanelUser = self::resolveCpanelUser();
        $cleanAgencySlug = self::normalizeAgencySlug($agency);
        $cleanProductSlug = self::normalizeProductSuffix($productSlug);
        $prefixPart = $cpanelUser !== '' ? "{$cpanelUser}_ps_" : 'ps_';
        $suffixPart = "_{$cleanProductSlug}";

        $maxSlugLen = 63 - strlen($prefixPart) - strlen($suffixPart);
        if (strlen($cleanAgencySlug) > $maxSlugLen && $maxSlugLen > 6) {
            $hash = substr(md5($cleanAgencySlug), 0, 4);
            $cleanAgencySlug = rtrim(substr($cleanAgencySlug, 0, $maxSlugLen - 5), '_') . '_' . $hash;
        }

        return "{$prefixPart}{$cleanAgencySlug}{$suffixPart}";
    }

    /**
     * Resolve the configured main Launchshop database name from .env/config.
     */
    public static function defaultLaunchshopDbName(): string
    {
        $configured = trim((string) self::cpanelConfig('launchshop_main_db', ''));
        if ($configured !== '') {
            return $configured;
        }

        $cpanelUser = self::resolveCpanelUser();
        return $cpanelUser !== '' ? "{$cpanelUser}_launchshop" : (string) config('database.connections.mysql.database', 'launchshop');
    }

    /**
     * Resolve the configured main WhatsApp automation database name from .env/config.
     */
    public static function defaultWhatsappDbName(): string
    {
        $configured = trim((string) self::cpanelConfig('whatsapp_db', ''));
        if ($configured !== '') {
            return $configured;
        }

        $cpanelUser = self::resolveCpanelUser();
        return $cpanelUser !== '' ? "{$cpanelUser}_whatautomation" : 'whatautomation';
    }

    /**
     * Build ordered list of candidate database names for an agency + optional product slug
     * dynamically from .env/config without hardcoded legacy tenant prefixes.
     *
     * @return list<string>
     */
    public static function candidateAgencyDatabases(Agency $agency, ?string $productSlug = null, ?string $explicitDbName = null): array
    {
        $cpanelUser = self::resolveCpanelUser();
        $slug = self::normalizeAgencySlug($agency);
        $prefix = $cpanelUser !== '' ? "{$cpanelUser}_" : '';

        $candidates = [];
        if (!empty($explicitDbName)) {
            $candidates[] = $explicitDbName;
        }

        if ($productSlug !== null && $productSlug !== '') {
            $candidates[] = self::buildAgencyProductDbName($agency, $productSlug);
            $cleanProd = str_replace('-', '_', strtolower(trim($productSlug)));
            $rawProd = strtolower(trim($productSlug));
            $candidates[] = "{$prefix}ps_{$slug}_{$rawProd}";
            $candidates[] = "{$prefix}ps_{$slug}_{$cleanProd}";
        }

        $candidates[] = self::buildAgencyProductDbName($agency, 'launchshop');
        $candidates[] = self::buildAgencyProductDbName($agency, 'website-builder');
        $candidates[] = self::buildAgencyProductDbName($agency, 'whatsappbulk');
        $candidates[] = "{$prefix}ps_{$slug}_launchshop";
        $candidates[] = "{$prefix}ps_{$slug}_websitebuilder";
        $candidates[] = "{$prefix}ps_{$slug}_website_builder";
        $candidates[] = "{$prefix}ps_{$slug}_whatsappbulk";
        $candidates[] = "{$prefix}ps_{$slug}_whatsapp_bulk";

        return array_values(array_unique(array_filter($candidates)));
    }

    /**
     * Create a dynamic database for an agency + product pair.
     */
    public function provisionDatabaseForAgencyProduct(Agency $agency, Product $product): ?string
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '512M');

        // Skip only for internal system super_admin if no custom agency domain is set
        if ($agency->type === 'super_admin' && empty($agency->custom_domain)) {
            return self::defaultLaunchshopDbName();
        }

        $productSlug = strtolower($product->slug ?? $product->name ?? 'launchshop');
        $dbName = self::buildAgencyProductDbName($agency, $productSlug);

        $this->createDatabase($dbName);

        // Import product tables into the newly created database
        $this->seedFreshProductSchema($dbName, $productSlug);

        return $dbName;
    }

    /**
     * Create & seed the main platform WhatsApp Bulk database (<CPANEL_USER>_whatautomation).
     */
    public function provisionMainWhatsappDatabase(): string
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '512M');
        $dbName = self::defaultWhatsappDbName();

        $this->createDatabase($dbName);
        $this->seedFreshProductSchema($dbName, 'whatsappbulk');

        return $dbName;
    }

    /**
     * Import schema into an already-created (possibly empty) database.
     */
    public function seedFreshProductSchema(string $dbName, string $productSlug = 'launchshop'): void
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '512M');

        $schemaFile = $this->resolveSchemaFile($productSlug);
        if (!$schemaFile) {
            throw new RuntimeException("SQL template for product '{$productSlug}' was not found. Place it in database/schema/");
        }

        // The app MySQL user in .env is not auto-linked to newly created cPanel DBs.
        $this->grantAppUserOnDatabase($dbName);
        $this->waitForTenantConnection($dbName);

        $tableCount = $this->countTables($dbName);
        $hasRequiredTables = false;
        $isWb = in_array(Str::slug($productSlug), ['website-builder', 'websitebuilder']);
        $isWa = in_array(Str::slug($productSlug), ['whatsappbulk', 'whatsapp-bulk', 'whatsapp', 'whatautomation', 'whatsapp-automation']);

        if ($tableCount > 0) {
            try {
                config(['database.connections.target_tenant_db' => $this->tenantConnectionConfig($dbName)]);
                DB::purge('target_tenant_db');
                $checkTable = $isWa ? 'accounts' : ($isWb ? 'wb_customers' : 'packages');
                $pkgCheck = DB::connection('target_tenant_db')->select("SHOW TABLES LIKE '{$checkTable}'");
                $hasRequiredTables = !empty($pkgCheck);
            } catch (Throwable $e) {
                $hasRequiredTables = false;
            }
        }

        if ($tableCount > 0 && $hasRequiredTables) {
            Log::info("Database {$dbName} already has {$tableCount} tables including required tables; skipping fresh schema import...");
            if (!$isWb && !$isWa) {
                $this->seedTemplateUsersFromMainDb($dbName);
            }
            return;
        }

        $importedViaCli = $this->importSqlViaMysqlCli($dbName, $schemaFile);

        if (!$importedViaCli || !$hasRequiredTables) {
            $this->importSqlViaPhp($dbName, $schemaFile);
        }

        $tableCount = $this->countTables($dbName);
        DB::purge('target_tenant_db');

        if ($tableCount < 1) {
            throw new RuntimeException("SQL import ran but {$dbName} still has no tables. Check storage/logs and cPanel DB privileges.");
        }

        Log::info("Populated {$tableCount} tables into {$dbName} from {$schemaFile}");

        // Automatically seed template users (themes) into every new agency DB (for Launchshop)
        if (!$isWb && !$isWa) {
            $this->seedTemplateUsersFromMainDb($dbName);
        }

        // Automatically configure WhatsApp Server URL, unique API keys, and enforce 100% clean data slate
        if ($isWa) {
            try {
                config(['database.connections.target_tenant_db' => $this->tenantConnectionConfig($dbName)]);
                DB::purge('target_tenant_db');
                $tenantDb = DB::connection('target_tenant_db');

                // 1. Ensure server URL and clean relative logo paths are configured
                $tenantDb->table('options')->updateOrInsert(
                    ['name' => 'whatsapp_server_url'],
                    ['value' => 'http://127.0.0.1:8000']
                );
                $tenantDb->table('options')->updateOrInsert(
                    ['name' => 'website_logo_dark'],
                    ['value' => 'img/logo-dark.png']
                );
                $tenantDb->table('options')->updateOrInsert(
                    ['name' => 'website_logo_brand_dark'],
                    ['value' => 'img/logo-brand-dark.png']
                );
                $tenantDb->table('options')->updateOrInsert(
                    ['name' => 'website_favicon'],
                    ['value' => 'img/favicon.png']
                );

                // 2. Generate a TRULY UNIQUE Access Token / API Key for the Agency Team
                $uniqueTeamToken = 'team_' . bin2hex(random_bytes(16));
                $tenantDb->table('teams')->where('id', 1)->update([
                    'id_secure' => $uniqueTeamToken,
                ]);

                // 3. Generate a TRULY UNIQUE user token for Admin
                $uniqueUserToken = 'adm_' . bin2hex(random_bytes(6));
                $tenantDb->table('users')->where('id', 1)->update([
                    'id_secure' => $uniqueUserToken,
                ]);

                // 4. Wipe any dummy contacts, campaigns, files, channels to ensure a 100% clean slate
                $tablesToClean = [
                    'accounts',
                    'files',
                    'notifications',
                    'notification_manual',
                    'whatsapp_contacts',
                    'whatsapp_phone_numbers',
                    'whatsapp_schedules',
                    'whatsapp_sessions',
                    'whatsapp_stats',
                    'whatsapp_chatbot',
                    'whatsapp_autoresponder',
                    'whatsapp_webhook',
                ];

                foreach ($tablesToClean as $table) {
                    try {
                        $tenantDb->statement("TRUNCATE TABLE `{$table}`");
                    } catch (\Throwable $ex) {}
                }

                Log::info("Auto-configured unique team token {$uniqueTeamToken} and cleaned test tables for {$dbName}");
            } catch (\Throwable $e) {
                Log::warning("Could not finalize WhatsApp configuration for {$dbName}: " . $e->getMessage());
            } finally {
                DB::purge('target_tenant_db');
            }
        }

        // Automatically ensure Website Builder settings table supports dynamic theme assignment
        if ($isWb) {
            try {
                config(['database.connections.target_tenant_db' => $this->tenantConnectionConfig($dbName)]);
                DB::purge('target_tenant_db');
                $tenantDb = DB::connection('target_tenant_db');

                // 1. Ensure template_type column exists on wb_agency_settings
                $hasCol = $tenantDb->select("SHOW COLUMNS FROM `wb_agency_settings` LIKE 'template_type'");
                if (empty($hasCol)) {
                    $tenantDb->statement("ALTER TABLE `wb_agency_settings` ADD COLUMN `template_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'digital_agency' AFTER `customer_id`");
                }

                // 2. Ensure customer_id column exists on wb_template_purchases
                $hasPurchCol = $tenantDb->select("SHOW COLUMNS FROM `wb_template_purchases` LIKE 'customer_id'");
                if (empty($hasPurchCol)) {
                    $tenantDb->statement("ALTER TABLE `wb_template_purchases` ADD COLUMN `customer_id` bigint(20) UNSIGNED NULL AFTER `id`");
                }

                Log::info("Verified dynamic theme columns on {$dbName}");
            } catch (\Throwable $e) {
                Log::warning("Could not finalize Website Builder configuration for {$dbName}: " . $e->getMessage());
            } finally {
                DB::purge('target_tenant_db');
            }
        }
    }

    /**
     * Seed template users (preview_template = 1) and their related data from the main
     * launchshop DB into the newly created agency DB.
     *
     * These template users ARE the "themes" shown on the /templates page.
     * Every new agency DB must have them so theme previews work immediately.
     *
     * Optional .env overrides:
     *   LAUNCHSHOP_MAIN_DB=<main_launchshop_db>
     *   LAUNCHSHOP_MAIN_DB_USER=<mysql_user>
     *   LAUNCHSHOP_MAIN_DB_PASS=<mysql_password>
     */
    protected function seedTemplateUsersFromMainDb(string $targetDbName): void
    {
        $mainDb   = self::defaultLaunchshopDbName();
        $mainUser = (string) self::cpanelConfig('launchshop_main_db_user', config('database.connections.mysql.username', ''));
        $mainPass = (string) self::cpanelConfig('launchshop_main_db_pass', config('database.connections.mysql.password', ''));
        $host     = (string) config('database.connections.mysql.host', '127.0.0.1');
        $port     = (string) config('database.connections.mysql.port', '3306');

        if ($mainUser === '' || $mainDb === '') {
            Log::info('seedTemplateUsers: Main Launchshop DB or user not configured — skipping template seeding.');
            return;
        }

        // Connect to main launchshop DB as its configured user
        try {
            $dsn    = "mysql:host={$host};port={$port};dbname={$mainDb};charset=utf8mb4";
            $srcPdo = new \PDO($dsn, $mainUser, $mainPass, [
                \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                \PDO::ATTR_TIMEOUT            => 10,
            ]);
        } catch (\Throwable $e) {
            Log::warning("seedTemplateUsers: Cannot connect to main DB '{$mainDb}': " . $e->getMessage());
            return;
        }

        // Connect to the newly created agency DB using dynamically resolved credentials
        $workingCreds = $this->workingCredentials[$targetDbName] ?? null;
        $targetUsersToTry = [];
        if ($workingCreds) {
            $targetUsersToTry[] = [$workingCreds['user'], $workingCreds['pass']];
        }
        $targetUsersToTry[] = [$mainUser, $mainPass];
        foreach ($this->getCandidateDbCredentials() as $cred) {
            $targetUsersToTry[] = [$cred['user'], $cred['pass']];
        }

        $tgtPdo = null;
        foreach ($targetUsersToTry as [$u, $p]) {
            if (empty($u)) continue;
            try {
                $tgtDsn = "mysql:host={$host};port={$port};dbname={$targetDbName};charset=utf8mb4";
                $tgtPdo = new \PDO($tgtDsn, $u, $p, [
                    \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
                    \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                    \PDO::ATTR_TIMEOUT            => 10,
                ]);
                if ($tgtPdo) break;
            } catch (\Throwable $e) {
                // Continue trying next candidate DB user
            }
        }

        if (!$tgtPdo) {
            Log::warning("seedTemplateUsers: Cannot connect to target DB '{$targetDbName}' with any candidate credentials.");
            return;
        }

        // Get template users from main DB
        try {
            $templateUsers = $srcPdo->query("SELECT * FROM users WHERE preview_template = 1 OR template_serial_number IS NOT NULL OR id IN (SELECT DISTINCT user_id FROM user_items WHERE user_id IS NOT NULL) OR username IN ('grocery', 'ecomgrocery', 'manti', 'skinflow', 'fashclo', 'electi', 'furial', 'kidsfa', 'petrashop', 'jewellery', 'clothing', 'fashion', 'furniture', 'pet', 'vegetables')")->fetchAll();
        } catch (\Throwable $e) {
            Log::warning("seedTemplateUsers: Cannot query users from {$mainDb}: " . $e->getMessage());
            return;
        }

        if (empty($templateUsers)) {
            Log::info("seedTemplateUsers: No template users found in {$mainDb} — nothing to seed.");
            return;
        }

        $userIds = array_column($templateUsers, 'id');
        $inList  = implode(',', array_map('intval', $userIds));

        // Tables to copy. Order matters for foreign key constraints.
        // 'fk' is the column that references the user id.
        $tablesToCopy = [
            ['table' => 'users',                            'fk' => null,      'rows' => $templateUsers],
            ['table' => 'memberships',                      'fk' => 'user_id', 'rows' => null],
            ['table' => 'user_basic_settings',              'fk' => 'user_id', 'rows' => null],
            ['table' => 'user_basic_extendes',              'fk' => 'user_id', 'rows' => null],
            ['table' => 'user_counter_information',         'fk' => 'user_id', 'rows' => null],
            ['table' => 'user_counter_sections',            'fk' => 'user_id', 'rows' => null],
            ['table' => 'user_email_templates',             'fk' => 'user_id', 'rows' => null],
            ['table' => 'user_blogs',                       'fk' => 'user_id', 'rows' => null],
            ['table' => 'user_faqs',                        'fk' => 'user_id', 'rows' => null],
            ['table' => 'user_languages',                   'fk' => 'user_id', 'rows' => null],
            ['table' => 'user_headings',                    'fk' => 'user_id', 'rows' => null],
            ['table' => 'user_seos',                        'fk' => 'user_id', 'rows' => null],
            ['table' => 'user_contacts',                    'fk' => 'user_id', 'rows' => null],
            ['table' => 'user_items',                       'fk' => 'user_id', 'rows' => null],
            ['table' => 'user_item_contents',               'fk' => 'user_id', 'rows' => null],
            ['table' => 'user_item_categories',             'fk' => 'user_id', 'rows' => null],
            ['table' => 'user_item_sub_categories',         'fk' => 'user_id', 'rows' => null],
            ['table' => 'user_currencies',                  'fk' => 'user_id', 'rows' => null],
            ['table' => 'user_footers',                     'fk' => 'user_id', 'rows' => null],
            ['table' => 'user_headers',                     'fk' => 'user_id', 'rows' => null],
            ['table' => 'user_menus',                       'fk' => 'user_id', 'rows' => null],
            ['table' => 'user_ulinks',                      'fk' => 'user_id', 'rows' => null],
            ['table' => 'hero_sliders',                     'fk' => 'user_id', 'rows' => null],
            ['table' => 'product_hero_sliders',             'fk' => 'user_id', 'rows' => null],
            ['table' => 'howit_work_sections',              'fk' => 'user_id', 'rows' => null],
            ['table' => 'about_us',                         'fk' => 'user_id', 'rows' => null],
            ['table' => 'about_us_features',                'fk' => 'user_id', 'rows' => null],
            ['table' => 'additional_sections',              'fk' => 'user_id', 'rows' => null],
            ['table' => 'banners',                          'fk' => 'user_id', 'rows' => null],
            ['table' => 'tabs',                             'fk' => 'user_id', 'rows' => null],
            ['table' => 'testimonials',                     'fk' => 'user_id', 'rows' => null],
            ['table' => 'user_item_images',                 'fk' => 'item_id', 'rows' => null],
            ['table' => 'product_variations',               'fk' => 'item_id', 'rows' => null],
            ['table' => 'product_variation_contents',       'fk' => 'product_variation_id', 'rows' => null],
            ['table' => 'product_variant_options',          'fk' => 'product_variation_id', 'rows' => null],
            ['table' => 'product_variant_option_contents',   'fk' => 'product_variant_option_id', 'rows' => null],
        ];


        // Disable FK checks in target DB for clean import
        $tgtPdo->exec('SET FOREIGN_KEY_CHECKS=0');

        foreach ($tablesToCopy as $entry) {
            $table     = $entry['table'];
            $fk        = $entry['fk'];
            $tableRows = $entry['rows'];

            try {
                // Check table exists in target DB before inserting
                $tblExists = $tgtPdo->query("SHOW TABLES LIKE '{$table}'")->fetchAll();
                if (empty($tblExists)) {
                    Log::debug("seedTemplateUsers: Table '{$table}' not found in {$targetDbName} — skipping.");
                    continue;
                }

                if ($tableRows === null) {
                    if ($fk === 'item_id') {
                        $tableRows = $srcPdo->query("SELECT * FROM {$table} WHERE item_id IN (SELECT id FROM user_items WHERE user_id IN ({$inList}))")->fetchAll();
                    } elseif ($fk === 'product_variation_id') {
                        $tableRows = $srcPdo->query("SELECT * FROM {$table} WHERE product_variation_id IN (SELECT id FROM product_variations WHERE item_id IN (SELECT id FROM user_items WHERE user_id IN ({$inList})))")->fetchAll();
                    } elseif ($fk === 'product_variant_option_id') {
                        $tableRows = $srcPdo->query("SELECT * FROM {$table} WHERE product_variant_option_id IN (SELECT id FROM product_variant_options WHERE product_variation_id IN (SELECT id FROM product_variations WHERE item_id IN (SELECT id FROM user_items WHERE user_id IN ({$inList}))))")->fetchAll();
                    } else {
                        $tableRows = $srcPdo->query("SELECT * FROM {$table} WHERE {$fk} IN ({$inList})")->fetchAll();
                    }
                }

                if (empty($tableRows)) {
                    continue;
                }

                $cols         = '`' . implode('`, `', array_keys($tableRows[0])) . '`';
                $placeholders = implode(', ', array_fill(0, count($tableRows[0]), '?'));
                $insertSql    = "REPLACE INTO `{$table}` ({$cols}) VALUES ({$placeholders})";
                $insertStmt   = $tgtPdo->prepare($insertSql);

                foreach ($tableRows as $row) {
                    $insertStmt->execute(array_values($row));
                }

                Log::info("seedTemplateUsers: Copied " . count($tableRows) . " rows → {$targetDbName}.{$table}");

            } catch (\Throwable $e) {
                Log::warning("seedTemplateUsers: Failed copying '{$table}' to {$targetDbName}: " . $e->getMessage());
            }
        }

        // Ensure user_items have clean item-matched slider images if thumbnail exists
        try {
            $itemsWithoutSliders = $tgtPdo->query("
                SELECT i.id, i.thumbnail 
                FROM user_items i 
                LEFT JOIN user_item_images img ON i.id = img.item_id 
                WHERE img.id IS NULL AND i.thumbnail IS NOT NULL AND i.thumbnail != ''
            ")->fetchAll(\PDO::FETCH_ASSOC);

            if (!empty($itemsWithoutSliders)) {
                $insertImgStmt = $tgtPdo->prepare("INSERT INTO user_item_images (item_id, image, created_at, updated_at) VALUES (?, ?, NOW(), NOW())");
                foreach ($itemsWithoutSliders as $item) {
                    $thumbName = basename(parse_url($item['thumbnail'], PHP_URL_PATH));
                    if (!empty($thumbName)) {
                        $insertImgStmt->execute([$item['id'], $thumbName]);
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning("seedTemplateUsers: Error setting thumbnail slider images: " . $e->getMessage());
        }

        $tgtPdo->exec('SET FOREIGN_KEY_CHECKS=1');

        Log::info("seedTemplateUsers: " . count($templateUsers) . " template users seeded into {$targetDbName}.");
    }

    /**
     * Provision databases for all existing White Label agencies
     */
    public function provisionExistingAgencies(bool $forceReseedEmpty = true): void
    {
        $agencies = Agency::where('type', 'white_label')->with('products')->get();
        $products = Product::where('is_active', true)->get();

        foreach ($agencies as $agency) {
            $assigned = $agency->products->isNotEmpty() ? $agency->products : $products;

            foreach ($assigned as $product) {
                try {
                    $this->provisionDatabaseForAgencyProduct($agency, $product);
                } catch (Throwable $e) {
                    Log::error("Provisioning failed for agency {$agency->id} / {$product->name}: ".$e->getMessage());
                }
            }
        }
    }

    protected function runCpanelCli(string $module, string $function, array $params): bool
    {
        if (!function_exists('exec')) {
            return false;
        }

        $paramStr = '';
        foreach ($params as $key => $val) {
            $paramStr .= ' ' . escapeshellarg($key) . '=' . escapeshellarg($val);
        }

        $uapiBins = ['/usr/bin/uapi', '/usr/local/cpanel/bin/uapi', 'uapi'];

        foreach ($uapiBins as $bin) {
            try {
                $cmd = sprintf('%s --output=json %s %s%s 2>&1', $bin, escapeshellarg($module), escapeshellarg($function), $paramStr);
                $output = [];
                $returnCode = -1;
                @\exec($cmd, $output, $returnCode);

                $rawOut = trim(implode("\n", $output ?? []));
                if ($returnCode === 0) {
                    $parsed = $this->parseCpanelUapiJson($rawOut);
                    if ($parsed === null || $parsed['ok']) {
                        Log::info("cPanel CLI ({$bin} {$module} {$function}) succeeded: " . substr($rawOut, 0, 240));
                        return true;
                    }
                    Log::warning("cPanel CLI ({$bin} {$module} {$function}) returned error: " . ($parsed['error'] ?? $rawOut));
                }
            } catch (Throwable $e) {
                // Try next binary
            }
        }

        return false;
    }

    protected function createDatabase(string $dbName): void
    {
        $cpanelUser = self::resolveCpanelUser();
        $dbSuffix = ($cpanelUser !== '' && str_starts_with($dbName, $cpanelUser . '_'))
            ? substr($dbName, strlen($cpanelUser) + 1)
            : $dbName;

        // cPanel UAPI Mysql::create_database expects full "<cpanelUser>_<name>" when CPANEL_USER is set.
        $candidateNames = $cpanelUser !== ''
            ? array_values(array_unique([$dbName, $dbSuffix]))
            : [$dbName];

        $cliCreated = false;
        $cpanelCreated = false;
        $directCreated = false;
        $cpanelErrors = [];
        $directError = null;

        // 1. Try local cPanel CLI uapi binary when running directly on the cPanel host
        foreach ($candidateNames as $nameToCreate) {
            if ($this->runCpanelCli('Mysql', 'create_database', ['name' => $nameToCreate])) {
                $cliCreated = true;
                break;
            }
        }

        // 2. Try cPanel UAPI over HTTP/HTTPS using CPANEL_* credentials from .env
        foreach ($candidateNames as $nameToCreate) {
            $res = $this->cpanelMysqlRequestResult('create_database', ['name' => $nameToCreate]);
            if ($res['ok']) {
                $cpanelCreated = true;
                Log::info("cPanel UAPI create_database ({$nameToCreate}) succeeded via {$res['url']}");
                break;
            }
            if (!empty($res['error'])) {
                $cpanelErrors[] = "{$nameToCreate}: {$res['error']}";
            }
        }

        // 3. Direct SQL CREATE DATABASE (works on local XAMPP/VPS or if MySQL user has CREATE privilege)
        try {
            DB::statement("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
            $directCreated = true;
        } catch (Throwable $e) {
            $directError = $e->getMessage();
            Log::info('Direct CREATE DATABASE notice: ' . $directError);
        }

        if (!$cliCreated && !$cpanelCreated && !$directCreated) {
            $cpanelConfigured = $this->hasCpanelCredentials();
            $hint = $cpanelConfigured
                ? 'cPanel UAPI error: ' . ($cpanelErrors ? implode(' | ', $cpanelErrors) : 'Unreachable or denied')
                : 'CPANEL_HOST / CPANEL_USER / CPANEL_API_TOKEN (or CPANEL_PASSWORD) are not configured in .env';

            throw new RuntimeException(
                "Could not create database '{$dbName}'. {$hint}" . ($directError ? " | MySQL: {$directError}" : '')
            );
        }

        $this->grantAppUserOnDatabase($dbName);
    }

    /**
     * Permanently drop / delete a tenant database from MySQL and cPanel.
     */
    public function dropDatabase(string $dbName): bool
    {
        $dropped = false;
        $cpanelUser = self::resolveCpanelUser();
        $dbSuffix = ($cpanelUser !== '' && str_starts_with($dbName, $cpanelUser . '_'))
            ? substr($dbName, strlen($cpanelUser) + 1)
            : $dbName;

        // 1. Direct MySQL DROP DATABASE
        try {
            DB::statement("DROP DATABASE IF EXISTS `{$dbName}`;");
            $dropped = true;
            Log::info("Direct MySQL DROP DATABASE `{$dbName}` executed successfully.");
        } catch (\Throwable $e) {
            Log::warning("Direct DROP DATABASE for {$dbName} notice: " . $e->getMessage());
        }

        $candidateNames = $cpanelUser !== ''
            ? array_values(array_unique([$dbName, $dbSuffix]))
            : [$dbName];

        // 2. cPanel CLI delete_database
        foreach ($candidateNames as $nameToDelete) {
            if ($this->runCpanelCli('Mysql', 'delete_database', ['name' => $nameToDelete])) {
                $dropped = true;
                break;
            }
        }

        // 3. cPanel HTTP UAPI delete_database
        foreach ($candidateNames as $nameToDelete) {
            $res = $this->cpanelMysqlRequestResult('delete_database', ['name' => $nameToDelete]);
            if ($res['ok']) {
                $dropped = true;
                Log::info("cPanel UAPI delete_database ({$nameToDelete}) succeeded via {$res['url']}");
                break;
            }
        }

        return $dropped;
    }

    /**
     * Identify and permanently drop all dedicated tenant databases belonging to an agency.
     */
    public function dropAgencyDatabases(Agency $agency): array
    {
        $cleanAgencySlug = self::normalizeAgencySlug($agency);
        $dbsToDrop = [];

        // 1. From agency_products pivot table
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('agency_products') && \Illuminate\Support\Facades\Schema::hasColumn('agency_products', 'db_name')) {
                $pivotDbs = DB::table('agency_products')
                    ->where('agency_id', $agency->id)
                    ->whereNotNull('db_name')
                    ->where('db_name', '!=', '')
                    ->pluck('db_name')
                    ->toArray();
                $dbsToDrop = array_merge($dbsToDrop, $pivotDbs);
            }
        } catch (\Throwable $e) {}

        // 2. Standard convention database names using current .env cPanel prefix
        if (!empty($cleanAgencySlug)) {
            $dbsToDrop[] = self::buildAgencyProductDbName($agency, 'launchshop');
            $dbsToDrop[] = self::buildAgencyProductDbName($agency, 'website-builder');
            $dbsToDrop[] = self::buildAgencyProductDbName($agency, 'whatsappbulk');
        }

        $dbsToDrop = array_values(array_unique(array_filter($dbsToDrop)));
        $results = [];

        foreach ($dbsToDrop as $dbName) {
            $results[$dbName] = $this->dropDatabase($dbName);
        }

        Log::info("Dropped databases for agency #{$agency->id} ({$agency->name}): " . json_encode($results));
        return $results;
    }

    /**
     * cPanel creates the empty DB under the account, but Laravel connects as
     * DB_USERNAME from .env. Assign ALL PRIVILEGES on the new database via cPanel UAPI/CLI/SQL.
     */
    protected function grantAppUserOnDatabase(string $dbName): void
    {
        $cpanelUser = self::resolveCpanelUser();
        $dbUsers = $this->mysqlUsersToGrant();

        foreach ($dbUsers as $dbUser) {
            // 1. Try direct MySQL GRANT queries first (works on local MySQL or if user has GRANT OPTION)
            foreach (['localhost', '127.0.0.1', '%'] as $host) {
                try {
                    DB::statement("GRANT ALL PRIVILEGES ON `{$dbName}`.* TO '{$dbUser}'@'{$host}'");
                    @DB::statement('FLUSH PRIVILEGES');
                } catch (Throwable $e) {
                    // Expected on shared cPanel where web user lacks GRANT OPTION
                }
            }

            // On cPanel, skip bare 'root' user when invoking UAPI/CLI
            if ($cpanelUser !== '' && strtolower($dbUser) === 'root') {
                continue;
            }

            $uapiUser = $cpanelUser !== '' && !str_starts_with($dbUser, $cpanelUser . '_') && $dbUser !== $cpanelUser
                ? "{$cpanelUser}_{$dbUser}"
                : $dbUser;

            // 2. Try cPanel CLI command
            $cliGranted = $this->runCpanelCli('Mysql', 'set_privileges_on_database', [
                'user' => $uapiUser,
                'database' => $dbName,
                'privileges' => 'ALL PRIVILEGES',
            ]);

            if ($cliGranted) {
                continue;
            }

            // 3. Try cPanel HTTP UAPI set_privileges_on_database (cPanel UAPI expects full prefixed user + db)
            $res = $this->cpanelMysqlRequestResult('set_privileges_on_database', [
                'user' => $uapiUser,
                'database' => $dbName,
                'privileges' => 'ALL PRIVILEGES',
            ]);

            if ($res['ok']) {
                Log::info("cPanel UAPI set_privileges_on_database granted '{$uapiUser}' on '{$dbName}'");
            } elseif (!empty($res['error'])) {
                Log::warning("cPanel UAPI grant warning for '{$uapiUser}' on '{$dbName}': {$res['error']}");
            }
        }
    }

    /**
     * Collect MySQL usernames dynamically from config/.env (never hardcoded tenant names).
     *
     * @return list<string>
     */
    protected function mysqlUsersToGrant(): array
    {
        $extraUsers = (array) self::cpanelConfig('grant_users', []);

        $users = array_merge([
            (string) config('database.connections.mysql.username', ''),
            (string) self::cpanelConfig('launchshop_main_db_user', ''),
            (string) self::cpanelConfig('admin_db_user', ''),
            (string) self::cpanelConfig('db_user', ''),
        ], $extraUsers);

        $cleaned = [];
        foreach ($users as $u) {
            $u = trim((string) $u);
            if ($u !== '' && !in_array($u, $cleaned, true)) {
                $cleaned[] = $u;
            }
        }

        return $cleaned;
    }

    protected function hasCpanelCredentials(): bool
    {
        $user = self::resolveCpanelUser();
        $pass = trim((string) self::cpanelConfig('password', ''));
        $token = trim((string) self::cpanelConfig('api_token', ''));

        return $user !== '' && ($pass !== '' || $token !== '');
    }

    /**
     * Parse cPanel UAPI JSON response body cleanly.
     *
     * @return array{ok: bool, error: ?string}|null
     */
    protected function parseCpanelUapiJson(string $body): ?array
    {
        $json = json_decode($body, true);
        if (!is_array($json) || (!array_key_exists('status', $json) && !array_key_exists('result', $json))) {
            return null;
        }

        // UAPI HTTP /execute wraps in root object {status, errors, messages, data}; CLI may wrap in {result: ...}
        $payload = isset($json['result']) && is_array($json['result']) ? $json['result'] : $json;
        $status = (int) ($payload['status'] ?? 0);
        $errors = array_values(array_filter((array) ($payload['errors'] ?? [])));
        $errorText = implode('; ', array_map('strval', $errors));

        if ($status === 1 && empty($errors)) {
            return ['ok' => true, 'error' => null];
        }

        // Treat "already exists" on database creation as idempotent success
        if ($errorText !== '' && stripos($errorText, 'already exists') !== false) {
            return ['ok' => true, 'error' => null];
        }

        return [
            'ok' => false,
            'error' => $errorText !== '' ? $errorText : 'cPanel UAPI returned status 0',
        ];
    }

    /**
     * Execute a cPanel UAPI Mysql request and return structured status + diagnostics.
     *
     * @return array{ok: bool, body: ?string, error: ?string, url: ?string}
     */
    protected function cpanelMysqlRequestResult(string $function, array $query): array
    {
        $cpanelUser = self::resolveCpanelUser();
        $cpanelPass = trim((string) self::cpanelConfig('password', ''));
        $cpanelToken = trim((string) self::cpanelConfig('api_token', ''));

        if ($cpanelUser === '' || ($cpanelPass === '' && $cpanelToken === '')) {
            return ['ok' => false, 'body' => null, 'error' => 'cPanel credentials missing in .env', 'url' => null];
        }

        $configuredHost = trim((string) self::cpanelConfig('host', ''));
        $configuredPort = (int) self::cpanelConfig('port', 2083);
        $useSsl = (bool) self::cpanelConfig('use_ssl', true);
        $verifySsl = (bool) self::cpanelConfig('verify_ssl', false);

        $hostsToTry = array_values(array_filter(array_unique([
            $configuredHost ?: null,
            !empty($_SERVER['HTTP_HOST']) ? explode(':', (string) $_SERVER['HTTP_HOST'])[0] : null,
            '127.0.0.1',
            'localhost',
        ])));

        $portsToTry = array_values(array_unique([$configuredPort ?: 2083, 2083, 2082]));

        $authMethods = [];
        if ($cpanelToken !== '') {
            $authMethods[] = ['type' => 'token', 'value' => $cpanelToken];
        }
        if ($cpanelPass !== '') {
            $authMethods[] = ['type' => 'basic', 'value' => $cpanelPass];
        }

        $lastError = null;
        $lastUrl = null;

        foreach ($hostsToTry as $cpanelHost) {
            foreach ($portsToTry as $port) {
                $proto = ($port === 2082) ? 'http' : ($useSsl ? 'https' : 'http');
                $url = "{$proto}://{$cpanelHost}:{$port}/execute/Mysql/{$function}";
                $lastUrl = $url;

                foreach ($authMethods as $auth) {
                    try {
                        $req = Http::timeout(10);
                        if (!$verifySsl) {
                            $req = $req->withoutVerifying();
                        }

                        if ($auth['type'] === 'token') {
                            $req = $req->withHeaders(['Authorization' => "cpanel {$cpanelUser}:{$auth['value']}"]);
                        } else {
                            $req = $req->withBasicAuth($cpanelUser, $auth['value']);
                        }

                        $res = $req->get($url, $query);

                        if ($res->successful()) {
                            $parsed = $this->parseCpanelUapiJson($res->body());
                            if ($parsed !== null && $parsed['ok']) {
                                return ['ok' => true, 'body' => $res->body(), 'error' => null, 'url' => $url];
                            }

                            $lastError = $parsed['error'] ?? ('Unexpected UAPI response: ' . substr($res->body(), 0, 200));
                            Log::warning("cPanel UAPI {$function} ({$auth['type']}) at {$url} failed: {$lastError}");
                            continue;
                        }

                        $lastError = "HTTP {$res->status()} from {$url}";
                        Log::debug("cPanel UAPI {$function} ({$auth['type']}) failed: {$lastError}");
                    } catch (Throwable $ex) {
                        $lastError = $ex->getMessage();
                        Log::debug("cPanel UAPI {$function} ({$auth['type']}) on {$cpanelHost}:{$port} exception: {$lastError}");
                    }
                }
            }
        }

        return ['ok' => false, 'body' => null, 'error' => $lastError, 'url' => $lastUrl];
    }

    protected function cpanelMysqlRequest(string $function, array $query): ?string
    {
        $res = $this->cpanelMysqlRequestResult($function, $query);
        return $res['ok'] ? $res['body'] : null;
    }

    protected function resolveSchemaFile(string $productSlug): ?string
    {
        $slug = str_replace('-', '_', Str::slug($productSlug));

        $candidates = [
            database_path("schema/{$slug}_clean_template.sql"),
            database_path("schema/{$productSlug}_clean_template.sql"),
            database_path("schema/{$slug}_schema.sql"),
            database_path("schema/{$productSlug}_schema.sql"),
            database_path('schema/website_builder_clean_template.sql'),
            database_path('schema/launchshop_clean_template.sql'),
            database_path('schema/launchshop_schema.sql'),
        ];

        if (in_array($slug, ['website_builder', 'websitebuilder'])) {
            array_unshift($candidates, database_path('schema/website_builder_clean_template.sql'));
        }

        if (in_array($slug, ['whatsappbulk', 'whatsapp_bulk', 'whatsapp', 'whatautomation', 'whatsapp_automation'])) {
            array_unshift($candidates, database_path('schema/whatsappbulk_clean_template.sql'));
        }

        foreach ($candidates as $file) {
            if (is_file($file) && filesize($file) > 100) {
                return $file;
            }
        }

        return null;
    }

    /**
     * Return list of candidate DB credentials dynamically from config/.env to try when connecting
     * to tenant databases (supports cPanel primary DB_USERNAME as well as empty local passwords).
     */
    protected function getCandidateDbCredentials(): array
    {
        $candidates = [];

        $addCandidate = static function (?string $user, ?string $pass) use (&$candidates): void {
            $u = trim((string) $user);
            if ($u === '') {
                return;
            }
            $candidates[] = ['user' => $u, 'pass' => (string) ($pass ?? '')];
        };

        // 1. Primary configured Laravel MySQL connection credentials from .env
        $addCandidate(
            config('database.connections.mysql.username'),
            config('database.connections.mysql.password')
        );

        // 2. Secondary/admin/main DB credentials from .env (via config/services.php)
        $addCandidate(
            self::cpanelConfig('admin_db_user'),
            self::cpanelConfig('admin_db_password')
        );
        $addCandidate(
            self::cpanelConfig('launchshop_main_db_user'),
            self::cpanelConfig('launchshop_main_db_pass')
        );

        // 3. cPanel account credentials when CPANEL_PASSWORD is provided
        $addCandidate(
            self::cpanelConfig('user'),
            self::cpanelConfig('password')
        );

        // Deduplicate candidates by user + pass
        $unique = [];
        foreach ($candidates as $c) {
            $key = $c['user'] . ':' . $c['pass'];
            if (!isset($unique[$key])) {
                $unique[$key] = $c;
            }
        }

        return array_values($unique);
    }

    protected function tenantConnectionConfig(string $dbName, ?string $user = null, ?string $pass = null): array
    {
        $mysql = config('database.connections.mysql');

        if ($user === null && isset($this->workingCredentials[$dbName])) {
            $user = $this->workingCredentials[$dbName]['user'];
            $pass = $this->workingCredentials[$dbName]['pass'];
        }

        if ($user !== null) {
            $mysql['username'] = $user;
            $mysql['password'] = (string) $pass;
        }

        $options = $mysql['options'] ?? [];

        if (extension_loaded('pdo_mysql')) {
            if (class_exists(\Pdo\Mysql::class) && defined(\Pdo\Mysql::class.'::ATTR_MULTI_STATEMENTS')) {
                $options[\Pdo\Mysql::ATTR_MULTI_STATEMENTS] = true;
            } elseif (defined('PDO::MYSQL_ATTR_MULTI_STATEMENTS')) {
                $options[PDO::MYSQL_ATTR_MULTI_STATEMENTS] = true;
            }
        }

        $mysql['database'] = $dbName;
        $mysql['options'] = $options;
        $mysql['strict'] = false;

        return $mysql;
    }

    protected function waitForTenantConnection(string $dbName): void
    {
        $lastError = null;
        $candidates = $this->getCandidateDbCredentials();

        for ($attempt = 1; $attempt <= 10; $attempt++) {
            foreach ($candidates as $candidate) {
                try {
                    $config = $this->tenantConnectionConfig($dbName, $candidate['user'], $candidate['pass']);
                    config(['database.connections.target_tenant_db' => $config]);
                    DB::purge('target_tenant_db');
                    DB::reconnect('target_tenant_db');
                    DB::connection('target_tenant_db')->getPdo();

                    // Working credentials found! Cache them for subsequent operations on $dbName
                    $this->workingCredentials[$dbName] = $candidate;
                    Log::info("Connected to tenant DB '{$dbName}' using user '{$candidate['user']}' (attempt {$attempt})");
                    return;
                } catch (Throwable $e) {
                    $lastError = $e;
                    Log::warning("Tenant DB connect attempt {$attempt} failed for {$dbName} with user '{$candidate['user']}': ".$e->getMessage());
                }
            }

            // Attempt to grant access via cPanel UAPI or direct SQL
            $this->grantAppUserOnDatabase($dbName);
            usleep(500000);
        }

        throw new RuntimeException("Could not connect to {$dbName}: ".($lastError?->getMessage() ?? 'unknown error'));
    }

    protected function countTables(string $dbName): int
    {
        config(['database.connections.target_tenant_db' => $this->tenantConnectionConfig($dbName)]);
        DB::purge('target_tenant_db');

        $rows = DB::connection('target_tenant_db')->select('SHOW TABLES');

        return count($rows);
    }

    protected function importSqlViaMysqlCli(string $dbName, string $schemaFile): bool
    {
        $mysqlBin = $this->findMysqlBinary();
        if (!$mysqlBin) {
            return false;
        }

        $creds = $this->workingCredentials[$dbName] ?? null;
        $host = config('database.connections.mysql.host', '127.0.0.1');
        $port = config('database.connections.mysql.port', '3306');
        $user = $creds['user'] ?? config('database.connections.mysql.username');
        $pass = (string) ($creds['pass'] ?? config('database.connections.mysql.password'));

        $cmd = sprintf(
            '%s --host=%s --port=%s --user=%s --default-character-set=utf8mb4 --force %s < %s 2>&1',
            escapeshellcmd($mysqlBin),
            escapeshellarg($host),
            escapeshellarg((string) $port),
            escapeshellarg($user),
            escapeshellarg($dbName),
            escapeshellarg($schemaFile)
        );

        if (!function_exists('exec')) {
            Log::info('exec() function is disabled or unavailable; falling back to PHP PDO import for '.$dbName);
            return false;
        }

        $prevPwd = getenv('MYSQL_PWD');
        putenv('MYSQL_PWD='.$pass);

        try {
            $output = [];
            $code = 0;
            @\exec($cmd, $output, $code);
            Log::info('mysql CLI import exit '.$code.' for '.$dbName.': '.implode("\n", array_slice($output, 0, 20)));

            return $code === 0;
        } catch (Throwable $e) {
            Log::warning('mysql CLI import exception: ' . $e->getMessage());
            return false;
        } finally {
            if ($prevPwd === false) {
                putenv('MYSQL_PWD');
            } else {
                putenv('MYSQL_PWD='.$prevPwd);
            }
        }
    }

    protected function findMysqlBinary(): ?string
    {
        $candidates = [
            self::cpanelConfig('mysql_binary'),
            'mysql',
            'D:\\xamp\\mysql\\bin\\mysql.exe',
            'C:\\xampp\\mysql\\bin\\mysql.exe',
            '/usr/bin/mysql',
        ];

        foreach ($candidates as $bin) {
            if (!$bin) {
                continue;
            }
            if (is_file($bin)) {
                return $bin;
            }
        }

        $which = stripos(PHP_OS, 'WIN') === 0 ? 'where mysql' : 'command -v mysql';
        $path = function_exists('shell_exec') ? @trim((string) \shell_exec($which)) : '';
        $first = $path ? preg_split('/\r\n|\n/', $path)[0] : '';

        return ($first && is_file($first)) ? $first : null;
    }

    /**
     * phpMyAdmin dumps cannot be imported with a single unprepared() call:
     * PDO only runs the first statement unless multi-query is enabled, and
     * START TRANSACTION + timeout/max_allowed_packet leaves an empty database.
     */
    protected function importSqlViaPhp(string $dbName, string $schemaFile): void
    {
        config(['database.connections.target_tenant_db' => $this->tenantConnectionConfig($dbName)]);
        DB::purge('target_tenant_db');

        $pdo = DB::connection('target_tenant_db')->getPdo();
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        $pdo->exec('SET UNIQUE_CHECKS=0');
        $pdo->exec('SET SQL_MODE="NO_AUTO_VALUE_ON_ZERO"');
        $pdo->exec('SET NAMES utf8mb4');

        $content = file_get_contents($schemaFile);

        $statements = preg_split('/;\s*[\r\n]+/', $content);
        $executed = 0;

        try {
            foreach ($statements as $stmt) {
                $sql = trim($stmt);
                if (empty($sql) || $sql === ';') {
                    continue;
                }

                if (preg_match('/^\s*(START TRANSACTION|COMMIT|ROLLBACK|USE\s+|CREATE\s+DATABASE)/i', $sql)) {
                    continue;
                }

                try {
                    $pdo->exec($sql);
                    $executed++;
                } catch (Throwable $e) {
                    $preview = substr(preg_replace('/\s+/', ' ', $sql), 0, 180);
                    Log::warning("SQL statement failed in {$dbName}: {$e->getMessage()} | {$preview}");
                }
            }
        } finally {
            try {
                $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
                $pdo->exec('SET UNIQUE_CHECKS=1');
            } catch (Throwable $e) {
                // ignore
            }
        }

        Log::info("PHP SQL import executed {$executed} statements into {$dbName}");
    }
}
