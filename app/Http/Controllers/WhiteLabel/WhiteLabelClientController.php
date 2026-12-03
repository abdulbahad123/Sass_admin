<?php

namespace App\Http\Controllers\WhiteLabel;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class WhiteLabelClientController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $agency = Agency::resolveCurrent($request, $user);
        if (!$agency) {
            return redirect()->route('whitelabel.dashboard')->with('error', 'Agency profile not found.');
        }

        $agencyProducts = DB::table('agency_products')
            ->join('products', 'products.id', '=', 'agency_products.product_id')
            ->where('agency_products.agency_id', $agency->id ?? 0)
            ->select('products.id as product_id', 'products.name as product_name', 'products.slug as product_slug', 'agency_products.db_name')
            ->get();

        if ($agencyProducts->isEmpty()) {
            $allProds = DB::table('products')->where('is_active', true)->get();
            $agencyProducts = collect();
            foreach ($allProds as $p) {
                $agencyProducts->push((object) [
                    'product_id'   => $p->id,
                    'product_name' => $p->name,
                    'product_slug' => $p->slug,
                    'db_name'      => \App\Services\DatabaseProvisioningService::buildAgencyProductDbName($agency, (string) $p->slug),
                ]);
            }
        }

        $clients = [];
        $productCounts = [];
        $seenKeys = [];

        foreach ($agencyProducts as $ap) {
            $meta = $this->normalizeProductMeta((string) ($ap->product_slug ?? ''), (string) ($ap->product_name ?? ''));
            $prodName = $meta['name'];
            $prodSlug = $meta['slug'];

            if (!isset($productCounts[$prodName])) {
                $productCounts[$prodName] = 0;
            }

            $dbsToScan = $this->resolveProductDbsForAgency($agency, $prodSlug, $ap->db_name ?? null);
            if (empty($dbsToScan)) {
                continue;
            }

            foreach ($dbsToScan as $foundDb) {
                // Extract Website Builder clients from wb_customers (and fallback users)
                if ($prodSlug === 'website-builder') {
                    $wbClients = $this->fetchWebsiteBuilderClients($foundDb, $ap->product_id, $prodName, $prodSlug);
                    foreach ($wbClients as $c) {
                        $key = $prodSlug . '|' . strtolower((string) $c['email']);
                        if (!isset($seenKeys[$key])) {
                            $seenKeys[$key] = true;
                            $clients[] = $c;
                            $productCounts[$prodName]++;
                        }
                    }
                    continue;
                }

                // Extract WhatsApp Bulk clients from users + plans + teams
                if ($prodSlug === 'whatsappbulk') {
                    $waClients = $this->fetchWhatsappBulkClients($foundDb, $ap->product_id, $prodName, $prodSlug);
                    foreach ($waClients as $c) {
                        $key = $prodSlug . '|' . strtolower((string) $c['email']);
                        if (!isset($seenKeys[$key])) {
                            $seenKeys[$key] = true;
                            $clients[] = $c;
                            $productCounts[$prodName]++;
                        }
                    }
                    continue;
                }

                // Extract Ecombuilder (Launchshop) clients from users + memberships + packages
                $lsClients = $this->fetchLaunchshopClients($foundDb, $ap->product_id, $prodName, $prodSlug);
                foreach ($lsClients as $c) {
                    $key = $prodSlug . '|' . strtolower((string) $c['email']);
                    if (!isset($seenKeys[$key])) {
                        $seenKeys[$key] = true;
                        $clients[] = $c;
                        $productCounts[$prodName]++;
                    }
                }
            }
        }

        // Include locally onboarded agency clients that are not yet present in tenant DBs
        $localUsers = User::where('agency_id', $agency->id ?? 0)->where('role', 'client')->with('product')->get();
        foreach ($localUsers as $lu) {
            $meta = $this->normalizeProductMeta((string) ($lu->product->slug ?? 'launchshop'), (string) ($lu->product->name ?? 'Ecombuilder'));
            $pName = $meta['name'];
            $pSlug = $meta['slug'];
            $key = $pSlug . '|' . strtolower((string) $lu->email);
            if (isset($seenKeys[$key])) {
                continue;
            }
            $seenKeys[$key] = true;

            $localStart = $lu->created_at ? $lu->created_at->copy() : now();
            $localExp = $this->computeExpiryMetrics(null, $localStart, 'Yearly');

            $clients[] = [
                'id'             => 'local_' . $lu->id,
                'name'           => $lu->name,
                'contact'        => $lu->name,
                'email'          => $lu->email,
                'phone'          => $lu->phone ?? 'N/A',
                'company'        => $lu->name,
                'domain'         => '',
                'location'       => 'India',
                'product_name'   => $pName,
                'product_slug'   => $pSlug,
                'product_id'     => $lu->product_id,
                'db_name'        => 'Local Directory',
                'plan'           => 'Growth',
                'price'          => null,
                'billing_term'   => 'Yearly',
                'payment_method' => 'Manual / Agency',
                'status'         => ucfirst($lu->status ?? 'active'),
                'joined'         => $localStart->format('M d, Y'),
                'start_date'     => $localStart->format('M d, Y'),
                'expiry_date'    => $localExp['label'],
                'days_left'      => $localExp['days_left'],
                'is_expired'     => $localExp['is_expired'],
            ];

            if (!isset($productCounts[$pName])) {
                $productCounts[$pName] = 0;
            }
            $productCounts[$pName]++;
        }

        $products = Product::where('is_active', true)->get();

        return view('whitelabel.clients.index', compact('user', 'agency', 'clients', 'products', 'productCounts'));
    }

    private function normalizeProductMeta(string $slug, string $name): array
    {
        $combined = strtolower(trim($slug . ' ' . $name));
        if (str_contains($combined, 'whatsapp') || str_contains($combined, 'bulk')) {
            return ['slug' => 'whatsappbulk', 'name' => 'WhatsApp Bulk'];
        }
        if (str_contains($combined, 'launchshop') || str_contains($combined, 'ecom') || str_contains($combined, 'store')) {
            return ['slug' => 'launchshop', 'name' => 'Ecombuilder'];
        }
        if (str_contains($combined, 'website') || str_contains($combined, 'webbuild') || str_contains($combined, 'builder')) {
            return ['slug' => 'website-builder', 'name' => 'Website Builder'];
        }
        return ['slug' => 'launchshop', 'name' => 'Ecombuilder'];
    }

    private function resolveProductDbsForAgency(Agency $agency, string $canonicalSlug, ?string $explicitDbName): array
    {
        $cpanelUser = \App\Services\DatabaseProvisioningService::resolveCpanelUser();
        $prefix = $cpanelUser !== '' ? "{$cpanelUser}_" : '';
        $agencySlug = strtolower(preg_replace('/[^a-z0-9]/i', '', (string) $agency->slug));

        $candidates = [];
        if (!empty($explicitDbName)) {
            $candidates[] = $explicitDbName;
        }
        $candidates[] = \App\Services\DatabaseProvisioningService::buildAgencyProductDbName($agency, $canonicalSlug);

        $suffixes = match ($canonicalSlug) {
            'launchshop'      => ['launchshop'],
            'website-builder' => ['webbuild', 'websitebuilder', 'website_builder', 'website-builder'],
            'whatsappbulk'    => ['whatsapp', 'whatsappbulk', 'whatsapp_bulk', 'whatsapp-bulk'],
            default           => [$canonicalSlug],
        };

        foreach ($suffixes as $sfx) {
            $candidates[] = "{$prefix}ps_{$agencySlug}_{$sfx}";
        }

        // Only allow primary saasreselling fallback when current agency itself IS saasreselling
        $isMainSaasReselling = ($agencySlug === 'saasreselling' || str_contains(strtolower((string) $agency->custom_domain), 'saasreselling'));
        if ($isMainSaasReselling && $canonicalSlug === 'whatsappbulk') {
            $candidates[] = \App\Services\DatabaseProvisioningService::defaultWhatsappDbName();
        }
        if ($isMainSaasReselling && $canonicalSlug === 'launchshop') {
            $candidates[] = \App\Services\DatabaseProvisioningService::defaultLaunchshopDbName();
        }

        $matched = [];
        foreach (array_values(array_unique(array_filter($candidates))) as $cand) {
            try {
                $rows = DB::select("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?", [$cand]);
                if (!empty($rows)) {
                    $matched[] = $cand;
                }
            } catch (\Throwable $e) {}
        }

        return $matched;
    }

    private function schemaHasTable(string $dbName, string $table): bool
    {
        try {
            $rows = DB::select(
                "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?",
                [$dbName, $table]
            );
            return !empty($rows);
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function schemaHasColumn(string $dbName, string $table, string $column): bool
    {
        try {
            $rows = DB::select(
                "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?",
                [$dbName, $table, $column]
            );
            return !empty($rows);
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function computeExpiryMetrics(?\Carbon\Carbon $expiryCarbon, ?\Carbon\Carbon $startCarbon = null, string $billingTerm = ''): array
    {
        if (!$expiryCarbon && $startCarbon) {
            $term = strtolower(trim($billingTerm));
            if (str_contains($term, 'year') || str_contains($term, 'annual')) {
                $expiryCarbon = $startCarbon->copy()->addYear();
            } elseif (str_contains($term, 'month')) {
                $expiryCarbon = $startCarbon->copy()->addMonth();
            } elseif (str_contains($term, 'quarter')) {
                $expiryCarbon = $startCarbon->copy()->addMonths(3);
            } elseif (str_contains($term, 'half')) {
                $expiryCarbon = $startCarbon->copy()->addMonths(6);
            } elseif (str_contains($term, 'week')) {
                $expiryCarbon = $startCarbon->copy()->addWeek();
            } elseif (str_contains($term, 'trial')) {
                $expiryCarbon = $startCarbon->copy()->addDays(7);
            }
        }

        if (!$expiryCarbon) {
            return ['label' => 'Not Set', 'days_left' => null, 'is_expired' => false];
        }
        $daysLeft = (int) now()->startOfDay()->diffInDays($expiryCarbon->copy()->startOfDay(), false);
        return [
            'label'      => $expiryCarbon->format('M d, Y'),
            'days_left'  => $daysLeft,
            'is_expired' => $daysLeft < 0,
        ];
    }

    private function fetchLaunchshopClients(string $dbName, ?int $productId, string $prodName, string $prodSlug): array
    {
        if (!$this->schemaHasTable($dbName, 'users')) {
            return [];
        }

        $clients = [];
        try {
            $query = DB::table("{$dbName}.users");
            if ($this->schemaHasColumn($dbName, 'users', 'preview_template')) {
                $query->where(function ($q) {
                    $q->whereNull('preview_template')
                      ->orWhere('preview_template', 0)
                      ->orWhere('preview_template', '0')
                      ->orWhere('preview_template', '');
                });
            }
            $tenantUsers = $query->orderByDesc('id')->get();
            $hasMemberships = $this->schemaHasTable($dbName, 'memberships');
            $hasPackages = $this->schemaHasTable($dbName, 'packages');

            foreach ($tenantUsers as $tu) {
                $name = trim(($tu->first_name ?? '') . ' ' . ($tu->last_name ?? ''));
                if (empty($name)) {
                    $name = $tu->shop_name ?? $tu->username ?? $tu->email ?? 'Client';
                }

                $planTitle = 'Standard';
                $planPrice = null;
                $billingTerm = 'Yearly';
                $paymentMethod = 'Online / Razorpay';
                $startCarbon = !empty($tu->created_at) ? \Carbon\Carbon::parse($tu->created_at) : null;
                $startLabel = $startCarbon ? $startCarbon->format('M d, Y') : 'N/A';
                $expiryCarbon = null;

                if ($hasMemberships) {
                    $memb = DB::table("{$dbName}.memberships")
                        ->where('user_id', $tu->id)
                        ->orderByDesc('id')
                        ->first();
                    if ($memb) {
                        $planPrice = isset($memb->price) ? (float) $memb->price : null;
                        $paymentMethod = !empty($memb->payment_method) ? $memb->payment_method : $paymentMethod;
                        if (!empty($memb->start_date)) {
                            $startCarbon = \Carbon\Carbon::parse($memb->start_date);
                            $startLabel = $startCarbon->format('M d, Y');
                        }
                        if (!empty($memb->expire_date)) {
                            $expiryCarbon = \Carbon\Carbon::parse($memb->expire_date);
                        }
                        if ($hasPackages && !empty($memb->package_id)) {
                            $pkg = DB::table("{$dbName}.packages")->where('id', $memb->package_id)->first();
                            if ($pkg) {
                                $planTitle = $pkg->title ?? $planTitle;
                                $billingTerm = ucfirst((string) ($pkg->term ?? $billingTerm));
                                if (($planPrice === null || $planPrice <= 0) && isset($pkg->price)) {
                                    $planPrice = (float) $pkg->price;
                                }
                            }
                        }
                    }
                }

                $exp = $this->computeExpiryMetrics($expiryCarbon, $startCarbon, $billingTerm);
                $location = implode(', ', array_filter([
                    $tu->city ?? null,
                    $tu->state ?? null,
                    $tu->country ?? null,
                ])) ?: 'India';

                $clients[] = [
                    'id'             => 'ls_' . $tu->id,
                    'name'           => $name,
                    'contact'        => $tu->username ?? $name,
                    'email'          => $tu->email ?? 'N/A',
                    'phone'          => !empty($tu->phone) ? trim((string) $tu->phone) : 'N/A',
                    'company'        => $tu->shop_name ?? '',
                    'domain'         => !empty($tu->username) ? $tu->username : '',
                    'location'       => $location,
                    'product_name'   => $prodName,
                    'product_slug'   => $prodSlug,
                    'product_id'     => $productId,
                    'db_name'        => $dbName,
                    'plan'           => $planTitle,
                    'price'          => $planPrice,
                    'billing_term'   => $billingTerm,
                    'payment_method' => $paymentMethod,
                    'status'         => ($tu->status ?? 1) == 1 ? 'Active' : 'Inactive',
                    'joined'         => !empty($tu->created_at) ? \Carbon\Carbon::parse($tu->created_at)->format('M d, Y') : 'N/A',
                    'start_date'     => $startLabel,
                    'expiry_date'    => $exp['label'],
                    'days_left'      => $exp['days_left'],
                    'is_expired'     => $exp['is_expired'],
                ];
            }
        } catch (\Throwable $e) {}

        return $clients;
    }

    private function fetchWebsiteBuilderClients(string $dbName, ?int $productId, string $prodName, string $prodSlug): array
    {
        $clients = [];
        try {
            $hasWbCustomers = $this->schemaHasTable($dbName, 'wb_customers');
            $hasWbPackages = $this->schemaHasTable($dbName, 'wb_packages');

            if ($hasWbCustomers) {
                $wbCustomers = DB::table("{$dbName}.wb_customers")->orderByDesc('id')->get();
                foreach ($wbCustomers as $wc) {
                    $planTitle = 'Starter';
                    $planPrice = null;
                    if ($hasWbPackages && !empty($wc->package_id)) {
                        $pkg = DB::table("{$dbName}.wb_packages")->where('id', $wc->package_id)->first();
                        if ($pkg) {
                            $planTitle = $pkg->name ?? $planTitle;
                            $planPrice = isset($pkg->monthly_price) ? (float) $pkg->monthly_price : null;
                        }
                    }

                    $startCarbon = !empty($wc->created_at) ? \Carbon\Carbon::parse($wc->created_at) : null;
                    $expiryCarbon = null;
                    if (!empty($wc->expire_date)) {
                        $expiryCarbon = \Carbon\Carbon::parse($wc->expire_date);
                    } elseif (!empty($wc->expires_at)) {
                        $expiryCarbon = \Carbon\Carbon::parse($wc->expires_at);
                    }
                    $exp = $this->computeExpiryMetrics($expiryCarbon, $startCarbon, 'Monthly');
                    $joined = $startCarbon ? $startCarbon->format('M d, Y') : 'N/A';

                    $clients[] = [
                        'id'             => 'wb_' . $wc->id,
                        'name'           => trim((string) ($wc->name ?? '')) ?: ($wc->company_name ?? $wc->email ?? 'Client'),
                        'contact'        => $wc->company_name ?? $wc->username ?? $wc->name ?? 'N/A',
                        'email'          => $wc->email ?? 'N/A',
                        'phone'          => !empty($wc->phone) ? trim((string) $wc->phone) : 'N/A',
                        'company'        => $wc->company_name ?? '',
                        'domain'         => !empty($wc->custom_domain) ? $wc->custom_domain : ($wc->subdomain ?? ''),
                        'location'       => 'India',
                        'product_name'   => $prodName,
                        'product_slug'   => $prodSlug,
                        'product_id'     => $productId,
                        'db_name'        => $dbName,
                        'plan'           => $planTitle,
                        'price'          => $planPrice,
                        'billing_term'   => 'Monthly',
                        'payment_method' => 'Agency Portal',
                        'status'         => ($wc->status ?? 1) == 1 ? 'Active' : 'Inactive',
                        'joined'         => $joined,
                        'start_date'     => $joined,
                        'expiry_date'    => $exp['label'],
                        'days_left'      => $exp['days_left'],
                        'is_expired'     => $exp['is_expired'],
                    ];
                }
            }
        } catch (\Throwable $e) {}

        return $clients;
    }

    private function fetchWhatsappBulkClients(string $dbName, ?int $productId, string $prodName, string $prodSlug): array
    {
        if (!$this->schemaHasTable($dbName, 'users')) {
            return [];
        }

        $clients = [];
        try {
            $hasPlans = $this->schemaHasTable($dbName, 'plans');
            $hasTeams = $this->schemaHasTable($dbName, 'teams');

            $users = DB::table("{$dbName}.users")
                ->where(function ($q) {
                    $q->whereNull('role')->orWhere('role', '!=', 2);
                })
                ->where('email', '!=', 'admin@admin.com')
                ->orderByDesc('id')
                ->get();

            foreach ($users as $tu) {
                $tuData = [];
                if (!empty($tu->data) && is_string($tu->data)) {
                    $decoded = json_decode($tu->data, true);
                    if (is_array($decoded)) {
                        $tuData = $decoded;
                    }
                }

                $teamRow = $hasTeams ? DB::table("{$dbName}.teams")->where('owner', $tu->id)->first() : null;
                $planTitle = 'Starter';
                $planPrice = null;
                $waBillingTerm = 'Monthly';
                if ($hasPlans && !empty($tu->plan_id)) {
                    $plan = DB::table("{$dbName}.plans")->where('id', $tu->plan_id)->first();
                    if ($plan) {
                        $planTitle = $plan->name ?? $planTitle;
                        $planPrice = isset($plan->price) ? (float) $plan->price : null;
                        if (isset($plan->type)) {
                            $waBillingTerm = ((int) $plan->type === 2) ? 'Yearly' : 'Monthly';
                        }
                    }
                }

                $joinedCarbon = null;
                if (!empty($tu->created) && is_numeric($tu->created)) {
                    $joinedCarbon = \Carbon\Carbon::createFromTimestamp((int) $tu->created);
                } elseif (!empty($tu->created_at)) {
                    $joinedCarbon = \Carbon\Carbon::parse($tu->created_at);
                }
                $joined = $joinedCarbon ? $joinedCarbon->format('M d, Y') : 'N/A';

                $expCarbon = null;
                $isLifetime = false;
                if (isset($tu->expiration_date) && is_numeric($tu->expiration_date)) {
                    $expTs = (int) $tu->expiration_date;
                    if ($expTs === -1) {
                        $isLifetime = true;
                    } elseif ($expTs > 0) {
                        $expCarbon = \Carbon\Carbon::createFromTimestamp($expTs);
                    }
                }
                $exp = $isLifetime
                    ? ['label' => 'Lifetime / Unlimited', 'days_left' => null, 'is_expired' => false]
                    : $this->computeExpiryMetrics($expCarbon, $joinedCarbon, $waBillingTerm);

                $name = trim((string) ($tu->fullname ?? ''));
                if ($name === '') {
                    $name = trim(($tu->first_name ?? '') . ' ' . ($tu->last_name ?? ''));
                }
                if ($name === '') {
                    $name = $tu->username ?? $tu->email ?? 'Client';
                }

                $statusVal = (int) ($tu->status ?? 1);
                $clients[] = [
                    'id'             => 'wa_' . $tu->id,
                    'name'           => $name,
                    'contact'        => $tu->username ?? $name,
                    'email'          => $tu->email ?? 'N/A',
                    'phone'          => $tu->phone ?? ($tuData['phone'] ?? 'N/A'),
                    'company'        => $teamRow->name ?? '',
                    'domain'         => '',
                    'location'       => $tu->timezone ?? 'Asia/Kolkata',
                    'product_name'   => $prodName,
                    'product_slug'   => $prodSlug,
                    'product_id'     => $productId,
                    'db_name'        => $dbName,
                    'plan'           => $planTitle,
                    'price'          => $planPrice,
                    'billing_term'   => $waBillingTerm,
                    'payment_method' => 'Portal / Gateway',
                    'status'         => in_array($statusVal, [1, 2], true) ? 'Active' : 'Inactive',
                    'joined'         => $joined,
                    'start_date'     => $joined,
                    'expiry_date'    => $exp['label'],
                    'days_left'      => $exp['days_left'],
                    'is_expired'     => $exp['is_expired'],
                ];
            }
        } catch (\Throwable $e) {}

        return $clients;
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $agency = Agency::resolveCurrent($request, $user);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'plan' => 'required|string',
            'product_id' => 'nullable|exists:products,id',
        ]);

        $defaultProduct = Product::where('slug', 'launchshop')->first() ?? Product::first();

        $client = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make('password'),
            'role' => 'client',
            'agency_id' => $agency->id ?? 0,
            'product_id' => $validated['product_id'] ?? ($defaultProduct->id ?? null),
            'status' => 'active',
        ]);

        AuditLog::create([
            'user_id' => $user->id,
            'user_name' => $user->name,
            'action' => "New client '{$client->name}' onboarded",
            'ip_address' => $request->ip(),
        ]);

        return redirect()->back()->with('success', "Client '{$client->name}' onboarded successfully into White Label Network!");
    }
}
