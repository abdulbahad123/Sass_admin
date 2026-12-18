<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\SuperAdmin\AgencyController;
use App\Http\Controllers\SuperAdmin\AuditLogController;
use App\Http\Controllers\SuperAdmin\DashboardController;
use App\Http\Controllers\SuperAdmin\PlanController;
use App\Http\Controllers\SuperAdmin\ProductController;
use App\Http\Controllers\SuperAdmin\WebsiteBuilderLimitsController;
use App\Http\Controllers\SuperAdmin\StaffController;
use App\Http\Controllers\SuperAdmin\SubscriptionController;
use App\Http\Middleware\SuperAdminMiddleware;
use Illuminate\Support\Facades\Route;

// Public Agency Landing Page & Legal Routes
Route::get('/', function (\Illuminate\Http\Request $request) {
    $host = strtolower($request->getHost());
    $rawHost = preg_replace('/^www\./i', '', $host);
    $cleanHost = preg_replace('/^(www|app|checkout|launchshop|websitebuilder|website-builder)\./i', '', $host);

    $mainSuperAdminHosts = [
        'saasreselling.com',
        'www.saasreselling.com',
        'localhost',
        '127.0.0.1',
    ];
    $configuredAdminHost = strtolower((string) env('MAIN_ADMIN_HOST', 'saasreselling.com'));
    if (!empty($configuredAdminHost)) {
        $mainSuperAdminHosts[] = $configuredAdminHost;
        $mainSuperAdminHosts[] = 'www.' . $configuredAdminHost;
    }

    // A host is the main SuperAdmin domain ONLY if it exactly equals saasreselling.com (or localhost / MAIN_ADMIN_HOST)
    // or is a subdomain strictly under saasreselling.com. Never match saasreselling.in or other agency TLDs!
    $isMainDomain = in_array($cleanHost, $mainSuperAdminHosts, true) || in_array($host, $mainSuperAdminHosts, true);
    if (!$isMainDomain) {
        foreach ($mainSuperAdminHosts as $pHost) {
            if ($pHost !== 'localhost' && $pHost !== '127.0.0.1' && str_ends_with($host, '.' . $pHost)) {
                $isMainDomain = true;
                break;
            }
        }
    }

    if ($isMainDomain) {
        return app(\App\Http\Controllers\SuperAdmin\LandingPageController::class)->show();
    }

    $agency = \App\Models\Agency::resolveCurrent($request);

    if ($agency) {
        if ($agency->type !== 'master' && app(\App\Services\AgencyExpiryService::class)->checkAndEnforceAgencyStatus($agency)) {
            return response()->view('whitelabel.suspended', compact('agency'), 503);
        }
        return view('whitelabel.website.public_landing', compact('agency'));
    }

    return redirect()->route('login');
})->name('agency.public_home');

$getAgencyForRoute = function (\Illuminate\Http\Request $request) {
    return \App\Models\Agency::resolveCurrent($request);
};

$getLandingData = function() {
    return app(\App\Http\Controllers\SuperAdmin\LandingPageController::class)->getLandingData();
};

Route::get('/about', function (\Illuminate\Http\Request $request) use ($getAgencyForRoute, $getLandingData) {
    $agency = $getAgencyForRoute($request);
    if ($agency && $agency->type !== 'master' && app(\App\Services\AgencyExpiryService::class)->checkAndEnforceAgencyStatus($agency)) {
        return response()->view('whitelabel.suspended', compact('agency'), 503);
    }
    return view('whitelabel.website.public_legal', ['type' => 'about', 'agency' => $agency, 'data' => $getLandingData()]);
})->name('agency.about');

Route::get('/contact', function (\Illuminate\Http\Request $request) {
    return redirect('/#contact');
})->name('agency.contact');
Route::post('/contact/submit', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'submitContactForm'])->name('agency.contact.submit');
Route::post('/book-free-live-demo', [\App\Http\Controllers\SuperAdmin\DemoRequestController::class, 'submit'])->name('demo.submit');

Route::get('/privacy-policy', function (\Illuminate\Http\Request $request) use ($getAgencyForRoute, $getLandingData) {
    $agency = $getAgencyForRoute($request);
    if ($agency) {
        if ($agency->type !== 'master' && app(\App\Services\AgencyExpiryService::class)->checkAndEnforceAgencyStatus($agency)) {
            return response()->view('whitelabel.suspended', compact('agency'), 503);
        }
        return view('whitelabel.website.public_legal', ['type' => 'privacy', 'pageTitle' => 'Privacy Policy', 'agency' => $agency, 'data' => $getLandingData()]);
    }
    return view('landing.legal', ['type' => 'privacy', 'title' => 'Privacy Policy', 'data' => $getLandingData()]);
})->name('agency.privacy');

Route::get('/terms-conditions', function (\Illuminate\Http\Request $request) use ($getAgencyForRoute, $getLandingData) {
    $agency = $getAgencyForRoute($request);
    if ($agency) {
        if ($agency->type !== 'master' && app(\App\Services\AgencyExpiryService::class)->checkAndEnforceAgencyStatus($agency)) {
            return response()->view('whitelabel.suspended', compact('agency'), 503);
        }
        return view('whitelabel.website.public_legal', ['type' => 'terms', 'pageTitle' => 'Terms and Conditions', 'agency' => $agency, 'data' => $getLandingData()]);
    }
    return view('landing.legal', ['type' => 'terms', 'title' => 'Terms and Conditions', 'data' => $getLandingData()]);
})->name('agency.terms');

Route::get('/shipping-policy', function (\Illuminate\Http\Request $request) use ($getAgencyForRoute, $getLandingData) {
    $agency = $getAgencyForRoute($request);
    if ($agency) {
        if ($agency->type !== 'master' && app(\App\Services\AgencyExpiryService::class)->checkAndEnforceAgencyStatus($agency)) {
            return response()->view('whitelabel.suspended', compact('agency'), 503);
        }
        return view('whitelabel.website.public_legal', ['type' => 'shipping', 'pageTitle' => 'Shipping & Delivery Policy', 'agency' => $agency, 'data' => $getLandingData()]);
    }
    return view('landing.legal', ['type' => 'shipping', 'title' => 'Shipping & Delivery Policy', 'data' => $getLandingData()]);
})->name('agency.shipping');

Route::get('/refund-policy', function (\Illuminate\Http\Request $request) use ($getAgencyForRoute, $getLandingData) {
    $agency = $getAgencyForRoute($request);
    if ($agency) {
        if ($agency->type !== 'master' && app(\App\Services\AgencyExpiryService::class)->checkAndEnforceAgencyStatus($agency)) {
            return response()->view('whitelabel.suspended', compact('agency'), 503);
        }
        return view('whitelabel.website.public_legal', ['type' => 'refund', 'pageTitle' => 'Refund Policy', 'agency' => $agency, 'data' => $getLandingData()]);
    }
    return view('landing.legal', ['type' => 'refund', 'title' => 'Refund & Cancellation Policy', 'data' => $getLandingData()]);
})->name('agency.refund');

Route::get('/cookie-policy', function () {
    return redirect()->route('agency.terms');
})->name('agency.cookies');

// Route aliases for policy pages
Route::get('/terms', function() { return redirect()->route('agency.terms'); });
Route::get('/terms_conditions', function() { return redirect()->route('agency.terms'); });
Route::get('/privacy', function() { return redirect()->route('agency.privacy'); });
Route::get('/refund', function() { return redirect()->route('agency.refund'); });
Route::get('/shipping', function() { return redirect()->route('agency.shipping'); });

// Authentication Routes — Protected Secret Admin URL (/F7_AdMn-GaTeWaY_9x)
$adminLoginSlug = trim((string) env('ADMIN_LOGIN_SLUG', 'F7_AdMn-GaTeWaY_9x'), '/');
if (empty($adminLoginSlug)) {
    $adminLoginSlug = 'F7_AdMn-GaTeWaY_9x';
}

Route::get('/' . $adminLoginSlug, [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/' . $adminLoginSlug, [LoginController::class, 'login']);

// Standard /login route:
// On main platform (saasreselling.com), returns 404 to hide admin from scanners & bots.
// On agency domains (e.g. saasreselling.in), allows agency owners & clients to log in normally!
Route::get('/login', function (\Illuminate\Http\Request $request) use ($adminLoginSlug) {
    $host = strtolower($request->getHost());
    $cleanHost = preg_replace('/^(www|app|checkout|launchshop|websitebuilder|website-builder)\./i', '', $host);
    $mainSuperAdminHosts = ['saasreselling.com', 'www.saasreselling.com', 'localhost', '127.0.0.1'];
    $configuredAdminHost = strtolower((string) env('MAIN_ADMIN_HOST', 'saasreselling.com'));
    if (!empty($configuredAdminHost)) {
        $mainSuperAdminHosts[] = $configuredAdminHost;
        $mainSuperAdminHosts[] = 'www.' . $configuredAdminHost;
    }

    $isMainDomain = in_array($cleanHost, $mainSuperAdminHosts, true) || in_array($host, $mainSuperAdminHosts, true);
    if (!$isMainDomain) {
        foreach ($mainSuperAdminHosts as $pHost) {
            if ($pHost !== 'localhost' && $pHost !== '127.0.0.1' && str_ends_with($host, '.' . $pHost)) {
                $isMainDomain = true;
                break;
            }
        }
    }

    if ($isMainDomain) {
        abort(404);
    }

    return app(LoginController::class)->showLoginForm($request);
});

Route::post('/login', function (\Illuminate\Http\Request $request) {
    $host = strtolower($request->getHost());
    $cleanHost = preg_replace('/^(www|app|checkout|launchshop|websitebuilder|website-builder)\./i', '', $host);
    $mainSuperAdminHosts = ['saasreselling.com', 'www.saasreselling.com', 'localhost', '127.0.0.1'];
    $configuredAdminHost = strtolower((string) env('MAIN_ADMIN_HOST', 'saasreselling.com'));
    if (!empty($configuredAdminHost)) {
        $mainSuperAdminHosts[] = $configuredAdminHost;
        $mainSuperAdminHosts[] = 'www.' . $configuredAdminHost;
    }

    $isMainDomain = in_array($cleanHost, $mainSuperAdminHosts, true) || in_array($host, $mainSuperAdminHosts, true);
    if (!$isMainDomain) {
        foreach ($mainSuperAdminHosts as $pHost) {
            if ($pHost !== 'localhost' && $pHost !== '127.0.0.1' && str_ends_with($host, '.' . $pHost)) {
                $isMainDomain = true;
                break;
            }
        }
    }

    if ($isMainDomain) {
        abort(404);
    }

    return app(LoginController::class)->login($request);
});

Route::get('/whitelabel-panel/login', [LoginController::class, 'showLoginForm'])->name('whitelabel.login');
Route::post('/whitelabel-panel/login', [LoginController::class, 'login']);
Route::get('/agency-portal/login', [LoginController::class, 'showLoginForm'])->name('agency.login');
Route::post('/agency-portal/login', [LoginController::class, 'login']);
Route::get('/agency_portal/login', [LoginController::class, 'showLoginForm']);
Route::post('/agency_portal/login', [LoginController::class, 'login']);
Route::get('/whitelabel-panel', function () {
    return redirect()->route('whitelabel.dashboard');
});
Route::get('/agency-portal', function () {
    return redirect()->route('whitelabel.dashboard');
});
Route::get('/agency_portal', function () {
    return redirect()->route('whitelabel.dashboard');
});

// One-Click Admin Access Signed SSO Route for Whitelabel / Master Agency Portals
Route::get('/agency-sso-login', function (\Illuminate\Http\Request $request) {
    $email = $request->query('email');
    $expires = $request->query('expires');
    $signature = $request->query('signature');
    $redirectPath = $request->query('redirect', '/whitelabel/dashboard');

    if (!$email || !$expires || !$signature) {
        return redirect()->route('login')->withErrors(['email' => 'Invalid SSO parameters.']);
    }

    if (time() > (int)$expires) {
        return redirect()->route('login')->withErrors(['email' => 'SSO link expired.']);
    }

    $candidateSecrets = array_values(array_unique(array_filter([
        env('SSO_SECRET_KEY'),
        config('services.sso.secret'),
        '9f4a7c1b8e2d6f0a3c5e7b9d1f3a5c7e9b1d3f5a7c9e1b3d5f7a9c1e3b5d7f9a',
        'LaunchshopSaaS_SSO_SecretKey_2026_SecureKey',
        'b4a8e2c1d9f3a7e5',
    ])));

    $signatureValid = false;
    foreach ($candidateSecrets as $sec) {
        if (hash_equals(hash_hmac('sha256', "{$email}|{$expires}", $sec), $signature)) {
            $signatureValid = true;
            break;
        }
    }

    if (!$signatureValid) {
        return redirect()->route('login')->withErrors(['email' => 'SSO signature verification failed.']);
    }

    $user = \App\Models\User::where('email', $email)->first();
    if (!$user) {
        $agency = \App\Models\Agency::where('email', $email)->first();
        if ($agency) {
            $user = \App\Models\User::where('agency_id', $agency->id)->first();
        }
    }

    if ($user) {
        if ($user->isSuperAdmin()) {
            return redirect()->route('login')->withErrors(['email' => 'Access Denied: Super Admin cannot log in via agency SSO.']);
        }
        \Illuminate\Support\Facades\Auth::login($user);
        return redirect($redirectPath);
    }

    return redirect()->route('login')->withErrors(['email' => 'User account not found for this agency.']);
})->name('agency.sso_login');
Route::get('/sso-agency-login', function (\Illuminate\Http\Request $request) {
    return redirect()->to('/agency-sso-login?' . http_build_query($request->all()));
});
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Super Admin Restricted Routes — Protected Under Secret Gateway Slug (/F7_AdMn-GaTeWaY_9x)
Route::prefix($adminLoginSlug)->name('admin.')->middleware([SuperAdminMiddleware::class])->group(function () use ($adminLoginSlug) {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Products Management (Launchshop, CRM, Builder, etc.)
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::patch('/products/{product}/toggle-status', [ProductController::class, 'toggleStatus'])->name('products.toggle-status');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

    // Website Builder White-Label Limits Management
    Route::get('/website-builder-limits', [WebsiteBuilderLimitsController::class, 'index'])->name('website-builder-limits.index');
    Route::post('/website-builder-limits/defaults', [WebsiteBuilderLimitsController::class, 'updateDefaults'])->name('website-builder-limits.update-defaults');
    Route::post('/website-builder-limits/agency', [WebsiteBuilderLimitsController::class, 'updateAgency'])->name('website-builder-limits.update-agency');

    // Agencies & Master Plan Agencies Management
    Route::get('/agencies', [AgencyController::class, 'index'])->name('agencies.index');
    Route::post('/agencies', [AgencyController::class, 'store'])->name('agencies.store');
    Route::post('/agencies/broadcast', [AgencyController::class, 'broadcast'])->name('agencies.broadcast');
    Route::put('/agencies/{agency}', [AgencyController::class, 'update'])->name('agencies.update');
    Route::patch('/agencies/{agency}/products/{product}', [AgencyController::class, 'toggleProductAccess'])->name('agencies.toggle-product');
    Route::post('/agencies/{agency}/reprovision-db', [AgencyController::class, 'reprovisionDatabase'])->name('agencies.reprovision-db');
    Route::delete('/agencies/{agency}', [AgencyController::class, 'destroy'])->name('agencies.destroy');

    // Plans & Pricing Management
    Route::get('/plans', [PlanController::class, 'index'])->name('plans.index');
    Route::post('/plans', [PlanController::class, 'store'])->name('plans.store');
    Route::put('/plans/{plan}', [PlanController::class, 'update'])->name('plans.update');
    Route::delete('/plans/{plan}', [PlanController::class, 'destroy'])->name('plans.destroy');

    // Subscriptions & Revenue Billing Oversight
    Route::get('/subscriptions', [SubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::patch('/subscriptions/{subscription}/status', [SubscriptionController::class, 'updateStatus'])->name('subscriptions.update-status');

    // White-Label Expiry & Storage Tracking & Recurring Daily Alerts
    Route::get('/agencies/expiring', [\App\Http\Controllers\SuperAdmin\AgencyExpiryController::class, 'index'])->name('agencies.expiring');
    Route::post('/agencies/{agency}/send-expiry-alert', [\App\Http\Controllers\SuperAdmin\AgencyExpiryController::class, 'sendAlert'])->name('agencies.send-expiry-alert');
    Route::post('/agencies/trigger-daily-alerts', [\App\Http\Controllers\SuperAdmin\AgencyExpiryController::class, 'triggerDailyAlerts'])->name('agencies.trigger-daily-alerts');
    Route::post('/agencies/{agency}/update-storage-limit', [\App\Http\Controllers\SuperAdmin\AgencyExpiryController::class, 'updateStorageLimit'])->name('agencies.update-storage-limit');
    Route::post('/agencies/expiry/save-settings', [\App\Http\Controllers\SuperAdmin\AgencyExpiryController::class, 'saveSettings'])->name('agencies.expiry.save-settings');
    Route::post('/agencies/{agency}/custom-pricing', [\App\Http\Controllers\SuperAdmin\AgencyExpiryController::class, 'saveCustomPricing'])->name('agencies.expiry.save-custom-pricing');
    Route::post('/agencies/{agency}/toggle-suspend', [\App\Http\Controllers\SuperAdmin\AgencyExpiryController::class, 'toggleSuspend'])->name('agencies.toggle-suspend');
    Route::post('/agencies/{agency}/billing-hold', [\App\Http\Controllers\SuperAdmin\AgencyExpiryController::class, 'setBillingHold'])->name('agencies.billing-hold');
    Route::post('/agencies/{agency}/release-hold', [\App\Http\Controllers\SuperAdmin\AgencyExpiryController::class, 'releaseBillingHold'])->name('agencies.release-hold');
    Route::post('/agencies/{agency}/renew-subscription', [\App\Http\Controllers\SuperAdmin\AgencyExpiryController::class, 'renewSubscription'])->name('agencies.renew-subscription');

    // Direct One-Click Admin Access (Credential-Free Login)
    Route::get('/agencies/{agency}/admin-login', [AgencyController::class, 'loginAsAgency'])->name('agencies.admin-login');
    Route::get('/stop-impersonating', function () {
        if (session()->has('impersonator_user_id')) {
            $adminId = session('impersonator_user_id');
            session()->forget('impersonator_user_id');
            session()->forget('impersonated_agency_id');
            session()->forget('current_agency_id');
            \Illuminate\Support\Facades\Auth::loginUsingId($adminId);
            return redirect()->route('admin.agencies.index')->with('success', 'Returned to Super Admin panel.');
        }
        return redirect()->route('admin.dashboard');
    })->name('agencies.stop-impersonating');
    
    // Profile & Platform Settings (Currency Switcher & Account Edit)
    Route::get('/profile', [\App\Http\Controllers\SuperAdmin\ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile', [\App\Http\Controllers\SuperAdmin\ProfileController::class, 'updateProfile'])->name('profile.update');
    Route::post('/settings', [\App\Http\Controllers\SuperAdmin\ProfileController::class, 'updateSettings'])->name('settings.update');

    // SaaSReselling Platform Landing Page Editor
    Route::get('/landing-page', [\App\Http\Controllers\SuperAdmin\LandingPageController::class, 'edit'])->name('landing-page.edit');
    Route::post('/landing-page', [\App\Http\Controllers\SuperAdmin\LandingPageController::class, 'update'])->name('landing-page.update');
    Route::post('/landing-page/upload', [\App\Http\Controllers\SuperAdmin\LandingPageController::class, 'uploadImage'])->name('landing-page.upload');
    Route::post('/landing-page/delete-image', [\App\Http\Controllers\SuperAdmin\LandingPageController::class, 'deleteImage'])->name('landing-page.delete-image');

    // Whitelabel Copyright & Attribution Management
    Route::get('/copyright', [\App\Http\Controllers\SuperAdmin\CopyrightController::class, 'index'])->name('copyright.index');
    Route::post('/copyright/{agency}/toggle', [\App\Http\Controllers\SuperAdmin\CopyrightController::class, 'toggleAttribution'])->name('copyright.toggle');

    // Demo Requests & Leads Management
    Route::get('/demo-requests', [\App\Http\Controllers\SuperAdmin\DemoRequestController::class, 'index'])->name('demo-requests.index');
    Route::patch('/demo-requests/{demoRequest}/status', [\App\Http\Controllers\SuperAdmin\DemoRequestController::class, 'updateStatus'])->name('demo-requests.update-status');
    Route::delete('/demo-requests/{demoRequest}', [\App\Http\Controllers\SuperAdmin\DemoRequestController::class, 'destroy'])->name('demo-requests.destroy');

    // Audit Logs
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

    // Staff Management
    Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
    Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
    Route::put('/staff/{staff}', [StaffController::class, 'update'])->name('staff.update');
    Route::delete('/staff/{staff}', [StaffController::class, 'destroy'])->name('staff.destroy');

    // Roles & Menu Permissions Management
    Route::post('/roles', [StaffController::class, 'storeRole'])->name('roles.store');
    Route::put('/roles/{role}', [StaffController::class, 'updateRole'])->name('roles.update');
    Route::delete('/roles/{role}', [StaffController::class, 'destroyRole'])->name('roles.destroy');
    Route::get('/roles/{role}/permissions', [StaffController::class, 'managePermissions'])->name('roles.permissions');
    Route::post('/roles/{role}/permissions', [StaffController::class, 'updatePermissions'])->name('roles.permissions.update');

    // Support Tickets Management (Staff & Agency Tickets)
    Route::get('/tickets', [\App\Http\Controllers\SuperAdmin\SuperAdminTicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/{ticket}', [\App\Http\Controllers\SuperAdmin\SuperAdminTicketController::class, 'show'])->name('tickets.show');
    Route::post('/tickets/{ticket}/reply', [\App\Http\Controllers\SuperAdmin\SuperAdminTicketController::class, 'reply'])->name('tickets.reply');
    Route::patch('/tickets/{ticket}/assign-staff', [\App\Http\Controllers\SuperAdmin\SuperAdminTicketController::class, 'assignStaff'])->name('tickets.assign-staff');
    Route::patch('/tickets/{ticket}/status', [\App\Http\Controllers\SuperAdmin\SuperAdminTicketController::class, 'updateStatus'])->name('tickets.update-status');
    Route::delete('/tickets/{ticket}', [\App\Http\Controllers\SuperAdmin\SuperAdminTicketController::class, 'destroy'])->name('tickets.destroy');

    // WhatsApp Gateway
    Route::get('/whatsapp-gateway', [\App\Http\Controllers\SuperAdmin\WhatsAppGatewayController::class, 'index'])->name('whatsapp-gateway.index');
    Route::post('/whatsapp-gateway', [\App\Http\Controllers\SuperAdmin\WhatsAppGatewayController::class, 'update'])->name('whatsapp-gateway.update');
    Route::post('/whatsapp-gateway/test', [\App\Http\Controllers\SuperAdmin\WhatsAppGatewayController::class, 'testSend'])->name('whatsapp-gateway.test');
});

// Protect legacy /admin path:
// Redirect authenticated Super Admin to secret gateway dashboard.
// Otherwise, return 404 so scanners and unauthorized bots cannot detect an admin area!
Route::get('/admin', function () use ($adminLoginSlug) {
    if (\Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Auth::user()->isSuperAdmin()) {
        return redirect('/' . $adminLoginSlug . '/dashboard');
    }
    abort(404);
});
Route::get('/admin/{any}', function () use ($adminLoginSlug) {
    if (\Illuminate\Support\Facades\Auth::check() && \Illuminate\Support\Facades\Auth::user()->isSuperAdmin()) {
        return redirect('/' . $adminLoginSlug . '/dashboard');
    }
    abort(404);
})->where('any', '.*');

// Shared Authenticated Product Single-Click SSO Launch Routes (Accessible to Super Admin, Master & White Label Agencies)
Route::middleware('auth')->group(function () use ($adminLoginSlug) {
    Route::get('/' . $adminLoginSlug . '/products/{product}/admin-launch', [ProductController::class, 'launchAdmin'])->name('admin.products.admin-launch');
    Route::get('/admin/products/{product}/admin-launch', [ProductController::class, 'launchAdmin']);
    Route::get('/products/{product}/admin-launch', [ProductController::class, 'launchAdmin'])->name('products.admin-launch');
});

// Master Agency Dedicated Portal Routes (Full Functionality Suite)
Route::prefix('master')->name('master.')->middleware([\App\Http\Middleware\MasterAgencyMiddleware::class])->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\MasterAgency\MasterDashboardController::class, 'index'])->name('dashboard');

    // 1. Sub-Agencies
    Route::get('/sub-agencies', [\App\Http\Controllers\MasterAgency\MasterSubAgencyController::class, 'index'])->name('sub-agencies.index');
    Route::post('/sub-agencies', [\App\Http\Controllers\MasterAgency\MasterSubAgencyController::class, 'store'])->name('sub-agencies.store');
    Route::put('/sub-agencies/{agency}', [\App\Http\Controllers\MasterAgency\MasterSubAgencyController::class, 'update'])->name('sub-agencies.update');
    Route::delete('/sub-agencies/{agency}', [\App\Http\Controllers\MasterAgency\MasterSubAgencyController::class, 'destroy'])->name('sub-agencies.destroy');
    Route::patch('/sub-agencies/{agency}/products/{product}', [\App\Http\Controllers\MasterAgency\MasterSubAgencyController::class, 'toggleProduct'])->name('sub-agencies.toggle-product');

    // 2. Clients
    Route::get('/clients', [\App\Http\Controllers\MasterAgency\MasterClientController::class, 'index'])->name('clients.index');
    Route::post('/clients', [\App\Http\Controllers\MasterAgency\MasterClientController::class, 'store'])->name('clients.store');

    // 3. Products & Access
    Route::get('/products', [\App\Http\Controllers\MasterAgency\MasterProductController::class, 'index'])->name('products.index');

    // 4. Plans & Pricing
    Route::get('/plans', [\App\Http\Controllers\MasterAgency\MasterPlanController::class, 'index'])->name('plans.index');
    Route::post('/plans', [\App\Http\Controllers\MasterAgency\MasterPlanController::class, 'store'])->name('plans.store');
    Route::put('/plans/{plan}', [\App\Http\Controllers\MasterAgency\MasterPlanController::class, 'update'])->name('plans.update');
    Route::delete('/plans/{plan}', [\App\Http\Controllers\MasterAgency\MasterPlanController::class, 'destroy'])->name('plans.destroy');

    // 5. Subscriptions
    Route::get('/subscriptions', [\App\Http\Controllers\MasterAgency\MasterSubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::patch('/subscriptions/{subscription}/status', [\App\Http\Controllers\MasterAgency\MasterSubscriptionController::class, 'updateStatus'])->name('subscriptions.update-status');

    // 6. Billing & Invoices
    Route::get('/billing', [\App\Http\Controllers\MasterAgency\MasterBillingController::class, 'index'])->name('billing.index');

    // 7. Reports & Analytics
    Route::get('/reports', [\App\Http\Controllers\MasterAgency\MasterReportController::class, 'index'])->name('reports.index');

    // 8. Custom Branding
    Route::get('/branding', [\App\Http\Controllers\MasterAgency\MasterBrandingController::class, 'index'])->name('branding.index');
    Route::post('/branding', [\App\Http\Controllers\MasterAgency\MasterBrandingController::class, 'update'])->name('branding.update');

    // 9. Team Members
    Route::get('/team', [\App\Http\Controllers\MasterAgency\MasterTeamController::class, 'index'])->name('team.index');
    Route::post('/team', [\App\Http\Controllers\MasterAgency\MasterTeamController::class, 'store'])->name('team.store');
    Route::delete('/team/{user}', [\App\Http\Controllers\MasterAgency\MasterTeamController::class, 'destroy'])->name('team.destroy');
    
    // Roles Management
    Route::post('/team/roles', [\App\Http\Controllers\MasterAgency\MasterTeamController::class, 'storeRole'])->name('team.roles.store');
    Route::put('/team/roles/{role}', [\App\Http\Controllers\MasterAgency\MasterTeamController::class, 'updateRole'])->name('team.roles.update');
    Route::delete('/team/roles/{role}', [\App\Http\Controllers\MasterAgency\MasterTeamController::class, 'destroyRole'])->name('team.roles.destroy');

    // 10. Settings
    Route::get('/settings', [\App\Http\Controllers\MasterAgency\MasterSettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings', [\App\Http\Controllers\MasterAgency\MasterSettingsController::class, 'update'])->name('settings.update');

    // 11. Integrations
    Route::get('/integrations', [\App\Http\Controllers\MasterAgency\MasterIntegrationController::class, 'index'])->name('integrations.index');

    // WhatsApp Gateway
    Route::get('/whatsapp-gateway', [\App\Http\Controllers\MasterAgency\MasterWhatsAppGatewayController::class, 'index'])->name('whatsapp-gateway.index');
    Route::post('/whatsapp-gateway', [\App\Http\Controllers\MasterAgency\MasterWhatsAppGatewayController::class, 'update'])->name('whatsapp-gateway.update');
    Route::post('/whatsapp-gateway/test', [\App\Http\Controllers\MasterAgency\MasterWhatsAppGatewayController::class, 'testSend'])->name('whatsapp-gateway.test');
});

// White Label Agency Dedicated Portal Routes
Route::prefix('whitelabel')->name('whitelabel.')->middleware([\App\Http\Middleware\WhiteLabelMiddleware::class])->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\WhiteLabel\WhiteLabelDashboardController::class, 'index'])->name('dashboard');

    // Manage Section
    Route::get('/clients', [\App\Http\Controllers\WhiteLabel\WhiteLabelClientController::class, 'index'])->name('clients.index');
    Route::post('/clients', [\App\Http\Controllers\WhiteLabel\WhiteLabelClientController::class, 'store'])->name('clients.store');
    Route::get('/products', [\App\Http\Controllers\WhiteLabel\WhiteLabelProductController::class, 'index'])->name('products.index');
    Route::get('/subscriptions', [\App\Http\Controllers\WhiteLabel\WhiteLabelSubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::get('/team', [\App\Http\Controllers\WhiteLabel\WhiteLabelTeamController::class, 'index'])->name('team.index');
    Route::post('/team', [\App\Http\Controllers\WhiteLabel\WhiteLabelTeamController::class, 'store'])->name('team.store');
    Route::put('/team/{member}', [\App\Http\Controllers\WhiteLabel\WhiteLabelTeamController::class, 'update'])->name('team.update');
    Route::delete('/team/{member}', [\App\Http\Controllers\WhiteLabel\WhiteLabelTeamController::class, 'destroy'])->name('team.destroy');
    Route::post('/team/roles', [\App\Http\Controllers\WhiteLabel\WhiteLabelTeamController::class, 'storeRole'])->name('team.roles.store');
    Route::put('/team/roles/{role}', [\App\Http\Controllers\WhiteLabel\WhiteLabelTeamController::class, 'updateRole'])->name('team.roles.update');
    Route::delete('/team/roles/{role}', [\App\Http\Controllers\WhiteLabel\WhiteLabelTeamController::class, 'destroyRole'])->name('team.roles.destroy');
    Route::get('/activity-logs', [\App\Http\Controllers\WhiteLabel\WhiteLabelGeneralController::class, 'activityLogs'])->name('activity-logs.index');

    // Billing & Support Section
    Route::get('/billing', [\App\Http\Controllers\WhiteLabel\WhiteLabelGeneralController::class, 'billing'])->name('billing.index');
    Route::get('/tickets', [\App\Http\Controllers\WhiteLabel\WhiteLabelTicketController::class, 'index'])->name('tickets.index');
    Route::post('/tickets', [\App\Http\Controllers\WhiteLabel\WhiteLabelTicketController::class, 'store'])->name('tickets.store');
    Route::get('/tickets/{ticket}', [\App\Http\Controllers\WhiteLabel\WhiteLabelTicketController::class, 'show'])->name('tickets.show');
    Route::post('/tickets/{ticket}/reply', [\App\Http\Controllers\WhiteLabel\WhiteLabelTicketController::class, 'reply'])->name('tickets.reply');

    // Configuration Section
    Route::get('/branding', [\App\Http\Controllers\WhiteLabel\WhiteLabelGeneralController::class, 'branding'])->name('branding.index');
    Route::post('/branding', [\App\Http\Controllers\WhiteLabel\WhiteLabelGeneralController::class, 'updateBranding'])->name('branding.update');
    Route::get('/ai-settings', [\App\Http\Controllers\WhiteLabel\WhiteLabelGeneralController::class, 'aiSettings'])->name('ai-settings.index');
    Route::post('/ai-settings', [\App\Http\Controllers\WhiteLabel\WhiteLabelGeneralController::class, 'updateAiSettings'])->name('ai-settings.update');
    Route::get('/whatsapp-gateway', [\App\Http\Controllers\WhiteLabel\WhiteLabelWhatsAppGatewayController::class, 'index'])->name('whatsapp-gateway.index');
    Route::post('/whatsapp-gateway', [\App\Http\Controllers\WhiteLabel\WhiteLabelWhatsAppGatewayController::class, 'update'])->name('whatsapp-gateway.update');
    Route::post('/whatsapp-gateway/test', [\App\Http\Controllers\WhiteLabel\WhiteLabelWhatsAppGatewayController::class, 'testSend'])->name('whatsapp-gateway.test');
    Route::get('/whatsapp_gateway', [\App\Http\Controllers\WhiteLabel\WhiteLabelWhatsAppGatewayController::class, 'index']);
    Route::post('/whatsapp_gateway', [\App\Http\Controllers\WhiteLabel\WhiteLabelWhatsAppGatewayController::class, 'update']);
    Route::post('/whatsapp_gateway/test', [\App\Http\Controllers\WhiteLabel\WhiteLabelWhatsAppGatewayController::class, 'testSend']);

    // Website & Landing Page Management Section
    Route::prefix('website')->name('website.')->group(function () {
        Route::get('/landing', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'landing'])->name('landing');
        Route::post('/landing', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'updateLanding'])->name('landing.update');

        Route::get('/about', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'about'])->name('about');
        Route::post('/about', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'updateAbout'])->name('about.update');

        Route::get('/services', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'services'])->name('services');
        Route::post('/services', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'updateServices'])->name('services.update');

        Route::get('/testimonials', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'testimonials'])->name('testimonials');
        Route::post('/testimonials', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'updateTestimonials'])->name('testimonials.update');

        Route::get('/faq', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'faq'])->name('faq');
        Route::post('/faq', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'updateFaq'])->name('faq.update');

        Route::get('/contact', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'contact'])->name('contact');
        Route::post('/contact', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'updateContact'])->name('contact.update');
        Route::post('/contact/smtp', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'updateSmtp'])->name('contact.smtp');
        Route::post('/contact/smtp/test', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'testSmtp'])->name('contact.smtp.test');
        Route::post('/contact/recaptcha', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'updateRecaptcha'])->name('contact.recaptcha');
        Route::patch('/contact/submissions/{id}/status', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'updateSubmissionStatus'])->name('contact.submissions.status');
        Route::delete('/contact/submissions/{id}', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'deleteSubmission'])->name('contact.submissions.delete');

        Route::get('/privacy', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'privacy'])->name('privacy');
        Route::post('/privacy', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'updatePrivacy'])->name('privacy.update');

        Route::get('/terms', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'terms'])->name('terms');
        Route::post('/terms', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'updateTerms'])->name('terms.update');

        Route::get('/shipping', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'shipping'])->name('shipping');
        Route::post('/shipping', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'updateShipping'])->name('shipping.update');

        Route::get('/refund', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'refund'])->name('refund');
        Route::post('/refund', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'updateRefund'])->name('refund.update');

        Route::get('/cookies', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'cookies'])->name('cookies');
        Route::post('/cookies', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'updateCookies'])->name('cookies.update');

        Route::get('/pricing', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'pricing'])->name('pricing');
        Route::post('/pricing', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'updatePricing'])->name('pricing.update');

        Route::get('/products', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'productsShowcase'])->name('products');
        Route::post('/products', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'updateProductsShowcase'])->name('products.update');

        Route::get('/preview', [\App\Http\Controllers\WhiteLabel\WhiteLabelWebsiteController::class, 'preview'])->name('preview');
    });
});
