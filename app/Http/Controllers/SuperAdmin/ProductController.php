<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index()
    {
        if (!auth()->user()->hasPermission(['view-products', 'manage-product-access'])) {
            abort(403, 'Access Denied: You do not have permission to view products.');
        }

        // Auto-sync product details (Ecombuilder name & Website Builder slug/icon)
        try {
            Product::where('slug', 'launchshop')->where('name', '!=', 'Ecombuilder')->update(['name' => 'Ecombuilder']);
            Product::where('slug', 'website-builder')->update(['slug' => 'websitebuilder', 'icon' => 'layout']);
            Product::where('slug', 'websitebuilder')->where(function ($q) {
                $q->whereNull('icon')->orWhere('icon', 'like', '%fa-%')->orWhere('icon', 'box');
            })->update(['icon' => 'layout']);
        } catch (\Throwable $e) {}

        $products = Product::withCount(['plans', 'agencies'])->get();

        // Strict order: 1: Launchshop (Ecombuilder), 2: Website Builder, 3: WhatsApp Bulk
        $orderMap = [
            'launchshop' => 1,
            'websitebuilder' => 2,
            'websitebuilder' => 2,
            'website-builder' => 2,
            'whatsappbulk' => 3,
        ];

        $products = $products->sortBy(function ($product) use ($orderMap) {
            return $orderMap[$product->slug] ?? 99;
        })->values();

        return view('admin.products.index', compact('products'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('manage-product-access')) {
            abort(403, 'Access Denied: You do not have permission to create products.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'tagline' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'icon' => 'nullable|string|max:50',
            'app_url' => 'nullable|url',
            'api_key' => 'nullable|string|max:255',
            'is_featured' => 'nullable|boolean',
        ]);

        $validated['slug'] = Str::slug($validated['name']);
        $validated['is_active'] = true;
        $validated['is_featured'] = $request->has('is_featured');
        $validated['api_key'] = $validated['api_key'] ?? 'pk_' . Str::random(24);

        $product = Product::create($validated);

        AuditLog::create([
            'user_id' => auth()->id(),
            'user_name' => auth()->user()->name,
            'action' => "Added SaaS Product: {$product->name}",
            'ip_address' => $request->ip(),
            'details' => $validated,
        ]);

        return redirect()->route('admin.products.index')->with('success', "Product '{$product->name}' created successfully!");
    }

    public function update(Request $request, Product $product)
    {
        if (!auth()->user()->hasPermission('manage-product-access')) {
            abort(403, 'Access Denied: You do not have permission to edit products.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'tagline' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'icon' => 'nullable|string|max:50',
            'app_url' => 'nullable|url',
            'api_key' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
            'is_featured' => 'nullable|boolean',
        ]);

        if ($product->slug === 'launchshop' || $product->slug === 'ecombuilder') {
            $validated['slug'] = 'launchshop';
        } elseif ($product->slug === 'websitebuilder' || $product->slug === 'website-builder') {
            $validated['slug'] = 'websitebuilder';
        } else {
            $validated['slug'] = Str::slug($validated['name']);
        }
        $validated['is_active'] = $request->has('is_active');
        $validated['is_featured'] = $request->has('is_featured');

        $product->update($validated);

        AuditLog::create([
            'user_id' => auth()->id(),
            'user_name' => auth()->user()->name,
            'action' => "Updated Product: {$product->name}",
            'ip_address' => $request->ip(),
            'details' => $validated,
        ]);

        return redirect()->route('admin.products.index')->with('success', "Product '{$product->name}' updated successfully!");
    }

    public function toggleStatus(Request $request, Product $product)
    {
        if (!auth()->user()->hasPermission('manage-product-access')) {
            abort(403, 'Access Denied: You do not have permission to toggle product status.');
        }

        $product->is_active = !$product->is_active;
        $product->save();

        $statusStr = $product->is_active ? 'Enabled' : 'Disabled';

        AuditLog::create([
            'user_id' => auth()->id(),
            'user_name' => auth()->user()->name,
            'action' => "{$statusStr} Product: {$product->name}",
            'ip_address' => $request->ip(),
            'details' => ['product_id' => $product->id, 'new_status' => $product->is_active],
        ]);

        return back()->with('success', "Product '{$product->name}' is now {$statusStr}.");
    }

    public function destroy(Request $request, Product $product)
    {
        if (!auth()->user()->hasPermission('manage-product-access')) {
            abort(403, 'Access Denied: You do not have permission to delete products.');
        }

        $name = $product->name;
        $product->delete();

        AuditLog::create([
            'user_id' => auth()->id(),
            'user_name' => auth()->user()->name,
            'action' => "Deleted Product: {$name}",
            'ip_address' => $request->ip(),
        ]);

        return redirect()->route('admin.products.index')->with('success', "Product '{$name}' deleted successfully!");
    }

    public function launchAdmin(Request $request, Product $product)
    {
        $authUser = auth()->user();
        if ($authUser && $authUser->isTeamMember()) {
            if (!$authUser->canAccessMenu('wl-products') || !$authUser->canAccessMenu('wl-product-' . $product->id)) {
                abort(403, 'Access Denied: Your assigned role does not have permission to access this product.');
            }
        }

        $agency = \App\Models\Agency::resolveCurrent($request, $authUser);
        // Use the agency's custom domain only if it actually has one set.
        // If agency is null or has no custom_domain, fall back to the actual request host.
        // This prevents the super admin from inheriting a white_label agency's domain
        // when launching products from saasreselling.com.
        if ($agency && !empty(trim((string) $agency->custom_domain))) {
            $rootDomain = preg_replace('/^(app|www|checkout|launchshop|ecombuilder|ecom-builder|websitebuilder|website-builder|whatsappbulk)\./i', '', $agency->clean_domain);
        } else {
            $currentHost = $request->getHost();
            $rootDomain = preg_replace('/^(app|www|checkout|launchshop|ecombuilder|ecom-builder|websitebuilder|website-builder|whatsappbulk)\./i', '', $currentHost);
        }
        $slug = $product->slug ?? Str::slug($product->name);
        $scheme = $request->getScheme() ?: 'https';

        $timestamp = time() + 300;
        $nonce = Str::random(16);
        $targetUser = 'Admin1@Launchshop';
        $secret = env('SSO_SECRET_KEY', 'LaunchshopSaaS_SSO_SecretKey_2026_SecureKey');

        $dataToSign = "{$targetUser}|{$timestamp}|{$nonce}";
        $signature = hash_hmac('sha256', $dataToSign, $secret);

        if ($slug === 'website-builder' || $slug === 'websitebuilder') {
            $ssoUrl = "https://websitebuilder.{$rootDomain}/admin/sso-login?" . http_build_query([
                'user' => $targetUser,
                'expires' => $timestamp,
                'nonce' => $nonce,
                'signature' => $signature,
            ]);
        } elseif ($slug === 'whatsappbulk' || $slug === 'whatsapp-bulk' || $slug === 'whatsapp') {
            $ssoUrl = "https://whatsappbulk.{$rootDomain}/admin/sso-login";
        } else {
            $launchSlug = ($slug === 'launchshop' || $slug === 'ecombuilder' || $slug === 'ecom-builder' || str_contains($slug, 'ecom') || str_contains($slug, 'shop')) ? 'ecombuilder' : $slug;
            $baseUrl = "https://{$launchSlug}.{$rootDomain}";
            $ssoUrl = "{$baseUrl}/X9_AdMiN-Portal_V7/sso-login?" . http_build_query([
                'user' => $targetUser,
                'expires' => $timestamp,
                'nonce' => $nonce,
                'signature' => $signature,
            ]);
        }

        AuditLog::create([
            'user_id' => auth()->id() ?? 1,
            'user_name' => auth()->user()->name ?? 'Super Admin',
            'action' => "Credential-Free Direct Admin Launch for Product: {$product->name}",
            'ip_address' => $request->ip(),
            'details' => ['product_id' => $product->id, 'sso_url' => $ssoUrl],
        ]);

        return redirect()->away($ssoUrl);
    }
}
