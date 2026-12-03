@extends('layouts.whitelabel')

@section('title', 'My Subscription')

@section('content')
<div class="space-y-6">
    <!-- Page Title -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-slate-900 font-heading">My White-Label Subscription</h2>
            <p class="text-xs text-slate-500 mt-0.5">Your active White-Label plan, renewal cycle, and expiration details for <strong>{{ $agency->name }}</strong>.</p>
        </div>
        <a href="{{ route('whitelabel.tickets.index') }}"
           class="px-4 py-2.5 bg-slate-900 hover:bg-blue-600 text-white rounded-xl text-xs font-bold shadow-sm inline-flex items-center space-x-1.5 self-start sm:self-auto transition-all">
            <i data-lucide="life-buoy" class="w-4 h-4"></i>
            <span>Request Plan Renewal / Upgrade</span>
        </a>
    </div>

    @if($currentSubscription)
        @php
            $statusLower = strtolower((string) ($currentSubscription->status ?? 'active'));
            $statusText = $isExpired ? 'Expired' : ucfirst($statusLower);
            $statusBadgeClass = $isExpired
                ? 'bg-rose-500/20 text-rose-100 border-rose-300/40'
                : (($daysRemaining !== null && $daysRemaining <= 15)
                    ? 'bg-amber-400/20 text-amber-100 border-amber-200/40'
                    : 'bg-emerald-400/20 text-emerald-100 border-emerald-200/40');
        @endphp

        <!-- Hero White-Label Plan Card -->
        <div class="rounded-3xl bg-gradient-to-br from-slate-900 via-blue-950 to-indigo-950 text-white p-6 sm:p-8 shadow-xl relative overflow-hidden">
            <div class="absolute -right-12 -top-12 w-56 h-56 rounded-full bg-blue-500/10 blur-2xl pointer-events-none"></div>

            <div class="relative flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="space-y-2">
                    <div class="flex items-center flex-wrap gap-2">
                        <span class="px-3 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wider bg-blue-500/25 text-blue-200 border border-blue-400/30">
                            White-Label Plan
                        </span>
                        <span class="px-3 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wider border {{ $statusBadgeClass }}">
                            {{ $statusText }}
                        </span>
                    </div>
                    <h3 class="text-2xl sm:text-3xl font-extrabold font-heading tracking-tight">
                        {{ $currentSubscription->plan->name ?? 'White Label Panel' }}
                    </h3>
                    <p class="text-xs text-slate-300 max-w-xl">
                        {{ $currentSubscription->plan->description ?? 'Full White-Label Agency Panel with custom branding, client management, and multi-product provisioning.' }}
                    </p>
                </div>

                <div class="bg-white/10 backdrop-blur border border-white/15 rounded-2xl px-6 py-4 min-w-[220px]">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-blue-200">Subscription Amount</p>
                    <div class="flex items-baseline space-x-1.5 mt-1">
                        <span class="text-2xl sm:text-3xl font-extrabold">₹{{ number_format((float) $currentSubscription->amount, 2) }}</span>
                        <span class="text-xs text-slate-300 font-semibold uppercase">/ {{ $currentSubscription->billing_cycle ?? 'Yearly' }}</span>
                    </div>
                    <p class="text-[11px] text-slate-300 mt-1">Agency: {{ $agency->name }}</p>
                </div>
            </div>

            <!-- Expiry Countdown & Metrics -->
            <div class="relative grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-7 pt-6 border-t border-white/10">
                <div class="bg-white/5 rounded-2xl p-4 border border-white/10">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Start Date</p>
                    <p class="text-sm font-bold text-white mt-1">
                        {{ $currentSubscription->starts_at ? $currentSubscription->starts_at->format('M d, Y') : ($agency->created_at ? $agency->created_at->format('M d, Y') : 'N/A') }}
                    </p>
                </div>

                <div class="bg-white/5 rounded-2xl p-4 border border-white/10">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Expiry Date</p>
                    <p class="text-sm font-bold {{ $isExpired ? 'text-rose-300' : 'text-white' }} mt-1">
                        {{ $currentSubscription->ends_at ? $currentSubscription->ends_at->format('M d, Y') : 'No Expiry Set' }}
                    </p>
                </div>

                <div class="bg-white/5 rounded-2xl p-4 border border-white/10">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Remaining Validity</p>
                    <p class="text-sm font-bold {{ $isExpired ? 'text-rose-300' : (($daysRemaining !== null && $daysRemaining <= 15) ? 'text-amber-300' : 'text-emerald-300') }} mt-1">
                        @if($daysRemaining === null)
                            Unlimited / Ongoing
                        @elseif($daysRemaining < 0)
                            Expired {{ abs($daysRemaining) }} day(s) ago
                        @elseif($daysRemaining === 0)
                            Expires Today
                        @else
                            {{ $daysRemaining }} day(s) left
                        @endif
                    </p>
                </div>

                <div class="bg-white/5 rounded-2xl p-4 border border-white/10">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Client Limit</p>
                    <p class="text-sm font-bold text-white mt-1">
                        {{ ($agency->max_clients ?? $currentSubscription->plan->max_clients ?? 0) > 0 ? number_format((int) ($agency->max_clients ?? $currentSubscription->plan->max_clients)) . ' End-Clients' : 'Unlimited Clients' }}
                    </p>
                </div>
            </div>

            @if($daysRemaining !== null)
                <div class="relative mt-5">
                    <div class="flex items-center justify-between text-[11px] font-semibold text-slate-300 mb-1.5">
                        <span>Subscription Validity Remaining</span>
                        <span>{{ $progressPercent }}%</span>
                    </div>
                    <div class="w-full h-2 bg-white/10 rounded-full overflow-hidden">
                        <div class="h-full rounded-full {{ $isExpired ? 'bg-rose-500' : ($daysRemaining <= 15 ? 'bg-amber-400' : 'bg-emerald-400') }}"
                             style="width: {{ max(4, min(100, $progressPercent)) }}%"></div>
                    </div>
                </div>
            @endif
        </div>
    @else
        <!-- Fallback when Agency has no explicit row in subscriptions table -->
        <div class="card-white rounded-3xl p-8 border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-blue-100 text-blue-700">White-Label Panel</span>
                <h3 class="text-xl font-bold text-slate-900 font-heading mt-2">{{ $agency->name }} — White-Label License</h3>
                <p class="text-xs text-slate-500 mt-1">Status: <strong class="text-emerald-600">{{ ucfirst($agency->status ?? 'active') }}</strong> • Please contact platform support to view or update your renewal schedule.</p>
            </div>
            <a href="{{ route('whitelabel.tickets.index') }}" class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold shadow-md shadow-blue-600/30 self-start sm:self-auto">
                Contact Support
            </a>
        </div>
    @endif

    <!-- Included White-Label Products -->
    <div class="card-white rounded-2xl p-6">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-sm font-bold text-slate-900 font-heading">Included White-Label Products</h3>
                <p class="text-xs text-slate-500">Products active under your White-Label plan</p>
            </div>
            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700">
                {{ $enabledProducts->count() }} Enabled
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            @forelse($enabledProducts as $product)
                <div class="p-4 rounded-2xl border border-slate-200 bg-slate-50/70 flex items-center space-x-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center flex-shrink-0">
                        <i data-lucide="box" class="w-5 h-5"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-slate-900 truncate">{{ $product->name }}</p>
                        <p class="text-[11px] text-emerald-600 font-semibold">Included in White-Label</p>
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-400 col-span-3">No products currently assigned to your agency.</p>
            @endforelse
        </div>
    </div>

    <!-- Agency's Own Renewal / Subscription History -->
    @if($subscriptions->isNotEmpty())
        <div class="card-white rounded-2xl p-6">
            <h3 class="text-sm font-bold text-slate-900 font-heading mb-4">My Subscription History</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-100 text-[11px] font-bold uppercase text-slate-400">
                            <th class="pb-3">Plan</th>
                            <th class="pb-3">Billing Cycle</th>
                            <th class="pb-3">Amount</th>
                            <th class="pb-3">Start Date</th>
                            <th class="pb-3">Expiry Date</th>
                            <th class="pb-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @foreach($subscriptions as $sub)
                            @php
                                $subExpired = $sub->ends_at && $sub->ends_at->isPast();
                            @endphp
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="py-4 font-bold text-slate-900">{{ $sub->plan->name ?? 'White Label Panel' }}</td>
                                <td class="py-4 uppercase text-indigo-600 font-bold">{{ $sub->billing_cycle ?? 'Yearly' }}</td>
                                <td class="py-4 font-extrabold text-emerald-600">₹{{ number_format((float) $sub->amount, 2) }}</td>
                                <td class="py-4 text-slate-600">{{ $sub->starts_at ? $sub->starts_at->format('M d, Y') : 'N/A' }}</td>
                                <td class="py-4 text-slate-600">{{ $sub->ends_at ? $sub->ends_at->format('M d, Y') : 'No Expiry' }}</td>
                                <td class="py-4">
                                    @if($subExpired)
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700">Expired</span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700">{{ ucfirst($sub->status ?? 'Active') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
