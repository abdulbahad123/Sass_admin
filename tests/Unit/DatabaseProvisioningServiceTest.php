<?php

namespace Tests\Unit;

use App\Models\Agency;
use App\Services\DatabaseProvisioningService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DatabaseProvisioningServiceTest extends TestCase
{
    public function test_resolves_cpanel_user_and_db_names_dynamically_from_config(): void
    {
        Config::set('services.cpanel.user', 'saasreselling');
        Config::set('services.cpanel.host', 'cpanel.example.test');
        Config::set('services.cpanel.api_token', 'TEST_TOKEN');
        Config::set('services.cpanel.launchshop_main_db', '');
        Config::set('services.cpanel.whatsapp_db', '');
        Config::set('database.connections.mysql.username', 'saasreselling_saasadminuser');
        Config::set('database.connections.mysql.database', 'saasreselling_saasadmin');

        $agency = new Agency([
            'name' => 'Acme Digital',
            'slug' => 'acme.in',
        ]);

        $this->assertSame('saasreselling', DatabaseProvisioningService::resolveCpanelUser());
        $this->assertSame('saasreselling_launchshop', DatabaseProvisioningService::defaultLaunchshopDbName());
        $this->assertSame('saasreselling_whatautomation', DatabaseProvisioningService::defaultWhatsappDbName());
        $this->assertSame(
            'saasreselling_ps_acme_launchshop',
            DatabaseProvisioningService::buildAgencyProductDbName($agency, 'launchshop')
        );
        $this->assertSame(
            'saasreselling_ps_acme_webbuild',
            DatabaseProvisioningService::buildAgencyProductDbName($agency, 'website-builder')
        );
        $this->assertSame(
            'saasreselling_ps_acme_whatsapp',
            DatabaseProvisioningService::buildAgencyProductDbName($agency, 'whatsappbulk')
        );
    }

    public function test_clamps_long_agency_database_names_under_64_characters(): void
    {
        Config::set('services.cpanel.user', 'saasreselling');

        $agency = new Agency([
            'name' => 'Very Long Enterprise White Label Reseller Agency Domain Name',
            'slug' => 'very_long_enterprise_white_label_reseller_agency_domain_name',
        ]);

        $dbName = DatabaseProvisioningService::buildAgencyProductDbName($agency, 'launchshop');
        $this->assertLessThanOrEqual(63, strlen($dbName));
        $this->assertStringStartsWith('saasreselling_ps_', $dbName);
        $this->assertStringEndsWith('_launchshop', $dbName);
    }

    public function test_infers_cpanel_prefix_from_mysql_username_when_cpanel_user_unset(): void
    {
        Config::set('services.cpanel.user', '');
        Config::set('database.connections.mysql.username', 'saasreselling_saasadminuser');
        Config::set('database.connections.mysql.database', 'saasreselling_saasadmin');

        $this->assertSame('saasreselling', DatabaseProvisioningService::resolveCpanelUser());
    }

    public function test_creates_database_and_grants_env_mysql_user_via_cpanel_uapi_with_basic_fallback(): void
    {
        Config::set('services.cpanel.user', 'saasreselling');
        Config::set('services.cpanel.host', 'cpanel.example.test');
        Config::set('services.cpanel.port', 2083);
        Config::set('services.cpanel.api_token', 'TOKEN_EXPIRED');
        Config::set('services.cpanel.password', 'SECRET_PASS');
        Config::set('services.cpanel.use_ssl', true);
        Config::set('services.cpanel.verify_ssl', false);
        Config::set('services.cpanel.grant_users', ['saasreselling_launchshopuser']);
        Config::set('database.connections.mysql.username', 'saasreselling_saasadminuser');
        Config::set('database.connections.mysql.password', 'dbpass');

        $calls = [];

        Http::fake(function (Request $request) use (&$calls) {
            $calls[] = [
                'url' => $request->url(),
                'auth' => $request->header('Authorization')[0] ?? '',
            ];

            // Simulate expired API token -> status 0 error, Basic auth -> status 1 success
            $authHeader = $request->header('Authorization')[0] ?? '';
            if (str_starts_with($authHeader, 'cpanel ')) {
                return Http::response([
                    'status' => 0,
                    'errors' => ['Invalid API token'],
                ], 200);
            }

            return Http::response([
                'status' => 1,
                'errors' => null,
                'data' => null,
            ], 200);
        });

        $service = new class extends DatabaseProvisioningService {
            public function exposeCreateDatabase(string $dbName): void
            {
                $this->createDatabase($dbName);
            }

            public function exposeMysqlUsersToGrant(): array
            {
                return $this->mysqlUsersToGrant();
            }

            protected function runCpanelCli(string $module, string $function, array $params): bool
            {
                return false;
            }
        };

        $users = $service->exposeMysqlUsersToGrant();
        $this->assertSame(['saasreselling_saasadminuser', 'saasreselling_launchshopuser'], $users);

        $service->exposeCreateDatabase('saasreselling_ps_acme_launchshop');

        $createCalls = array_values(array_filter($calls, fn ($c) => str_contains($c['url'], '/execute/Mysql/create_database')));
        $grantCalls = array_values(array_filter($calls, fn ($c) => str_contains($c['url'], '/execute/Mysql/set_privileges_on_database')));

        $this->assertNotEmpty($createCalls, 'Expected cPanel UAPI create_database call');
        $this->assertStringContainsString('https://cpanel.example.test:2083/execute/Mysql/create_database', $createCalls[0]['url']);
        $this->assertStringContainsString('name=saasreselling_ps_acme_launchshop', $createCalls[0]['url']);
        $this->assertCount(4, $grantCalls, 'Expected token fail + Basic fallback per configured user (2 users * 2 calls)');
    }

    public function test_surfaces_exact_cpanel_error_when_database_creation_fails(): void
    {
        Config::set('services.cpanel.user', 'saasreselling');
        Config::set('services.cpanel.host', 'cpanel.example.test');
        Config::set('services.cpanel.port', 2083);
        Config::set('services.cpanel.api_token', 'TOKEN');
        Config::set('services.cpanel.password', '');

        Http::fake([
            '*' => Http::response(['status' => 0, 'errors' => ['Permission denied for UAPI']], 200),
        ]);

        $service = new class extends DatabaseProvisioningService {
            public function exposeCreateDatabase(string $dbName): void
            {
                $this->createDatabase($dbName);
            }

            protected function runCpanelCli(string $module, string $function, array $params): bool
            {
                return false;
            }
        };

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Permission denied for UAPI');

        $service->exposeCreateDatabase('saasreselling_ps_fail_launchshop');
    }
}
