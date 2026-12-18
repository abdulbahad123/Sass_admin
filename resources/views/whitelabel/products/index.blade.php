@extends('layouts.whitelabel')

@section('title', 'Authorized SaaS Products')

@section('content')
<div class="space-y-6">
    <div>
        <h2 class="text-xl font-bold text-slate-900 font-heading">Authorized SaaS Products</h2>
        <p class="text-xs text-slate-500">Enable or configure white-label products for your client network</p>
    </div>

    @php
        $orderedProducts = collect($products)->sortBy(function ($prod) {
            $identifier = strtolower(trim(($prod->slug ?? '') . ' ' . ($prod->name ?? '')));
            // 1) Ecom Builder
            if (str_contains($identifier, 'ecom') || str_contains($identifier, 'launchshop') || str_contains($identifier, 'store') || str_contains($identifier, 'shop')) {
                return 1;
            }
            // 2) Website Builder
            if (str_contains($identifier, 'website') || str_contains($identifier, 'site') || (str_contains($identifier, 'builder') && !str_contains($identifier, 'ecom'))) {
                return 2;
            }
            // 3) WhatsApp Bulk
            if (str_contains($identifier, 'whatsapp') || str_contains($identifier, 'bulk') || str_contains($identifier, 'wa')) {
                return 3;
            }
            return 99;
        })->values();
    @endphp

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($orderedProducts as $prod)
            @php
                $pIdent = strtolower(trim(($prod->slug ?? '') . ' ' . ($prod->name ?? '')));
                $isEcomFallback = str_contains($pIdent, 'ecom') || str_contains($pIdent, 'launchshop') || str_contains($pIdent, 'store') || str_contains($pIdent, 'shop');
                $fallbackSub = $isEcomFallback ? 'ecombuilder' : \Illuminate\Support\Str::slug($prod->name);
                $subdomainUrl = isset($agency) && $agency ? $agency->getProductSubdomainUrl($prod->slug ?? $prod->name) : "https://{$fallbackSub}.saasreselling.com";
            @endphp
            <div class="card-white rounded-2xl p-6 flex flex-col justify-between space-y-4 hover:shadow-md transition">
                <div class="flex items-center space-x-3">
                    <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold text-lg">
                        <i data-lucide="box" class="w-6 h-6"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-900 font-heading text-base">{{ $prod->name }}</h3>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700">Active</span>
                    </div>
                </div>
                <p class="text-xs text-slate-500">{{ $prod->description ?? 'White-label SaaS product suite enabled for your end-clients.' }}</p>
                <div class="space-y-1 bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                    <span class="text-[10px] text-slate-400 font-semibold block">Subdomain App Launch URL:</span>
                    <a href="{{ $subdomainUrl }}" target="_blank" class="text-xs font-mono font-bold text-indigo-600 hover:text-indigo-800 flex items-center truncate">
                        <i data-lucide="globe" class="w-3.5 h-3.5 mr-1 flex-shrink-0 text-indigo-500"></i>
                        <span class="truncate">{{ $subdomainUrl }}</span>
                    </a>
                </div>
                <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs gap-2">
                    <a href="{{ $subdomainUrl }}" target="_blank" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl flex items-center space-x-1 border border-slate-200">
                        <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                        <span>Live Preview</span>
                    </a>

                    <a href="{{ route('admin.products.admin-launch', $prod) }}" target="_blank" 
                       class="py-2 px-3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl flex items-center space-x-1.5 shadow-sm">
                        <i data-lucide="key" class="w-3.5 h-3.5"></i>
                        <span>Admin Access</span>
                    </a>
                </div>
            </div>
        @empty
            <div class="col-span-full card-white rounded-2xl p-10 text-center border border-slate-200 space-y-2">
                <i data-lucide="lock" class="w-8 h-8 text-slate-300 mx-auto"></i>
                <p class="text-sm font-bold text-slate-700">No products assigned to your role</p>
                <p class="text-xs text-slate-500">Contact your agency owner to grant product access for your role.</p>
            </div>
        @endforelse
</div>
</div>
@endsection