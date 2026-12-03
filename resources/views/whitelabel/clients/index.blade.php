@extends('layouts.whitelabel')

@section('title', 'End-Clients Directory')

@section('header_actions')
    <button onclick="document.getElementById('addClientModal').classList.remove('hidden')" 
            class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-xl shadow-lg shadow-blue-600/30 flex items-center space-x-1.5 transition-all whitespace-nowrap">
        <i data-lucide="plus" class="w-4 h-4"></i>
        <span>Add New Client</span>
    </button>
@endsection

@section('content')
<div class="space-y-6">
    <!-- Top Header & Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-3">
                <h2 class="text-xl font-bold text-slate-900 font-heading">Client Management</h2>
                <span class="px-2.5 py-1 rounded-full text-xs font-extrabold bg-blue-100 text-blue-700">
                    {{ count($clients) }} Total Clients
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-1">Unified client directory across Ecombuilder, Website Builder, and WhatsApp Bulk.</p>
        </div>
        <button onclick="document.getElementById('addClientModal').classList.remove('hidden')" 
                class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold shadow-md shadow-blue-600/30 flex items-center space-x-1.5 self-start sm:self-auto transition-all">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Add New Client</span>
        </button>
    </div>

    <!-- Filter Bar: Product Filter Pills & Search -->
    <div class="card-white rounded-2xl p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex items-center flex-wrap gap-2">
            <button type="button" onclick="filterClientsByProduct('all', this)"
                    class="product-filter-btn active px-3.5 py-2 rounded-xl text-xs font-bold bg-slate-900 text-white shadow-sm transition-all">
                All Products ({{ count($clients) }})
            </button>
            @foreach($productCounts as $pName => $pCount)
                @php
                    $pillColor = match (true) {
                        str_contains(strtolower($pName), 'whatsapp') => 'text-emerald-700 bg-emerald-50 border-emerald-200 hover:bg-emerald-100',
                        str_contains(strtolower($pName), 'website')  => 'text-sky-700 bg-sky-50 border-sky-200 hover:bg-sky-100',
                        default                                      => 'text-indigo-700 bg-indigo-50 border-indigo-200 hover:bg-indigo-100',
                    };
                @endphp
                <button type="button" onclick="filterClientsByProduct('{{ $pName }}', this)"
                        class="product-filter-btn px-3.5 py-2 rounded-xl text-xs font-bold border {{ $pillColor }} transition-all">
                    {{ $pName }}: {{ $pCount }}
                </button>
            @endforeach
        </div>

        <div class="relative w-full md:w-72">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
            <input type="text" id="clientSearchInput" oninput="applyClientFilters()"
                   placeholder="Search name, email, plan..."
                   class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500">
        </div>
    </div>

    <!-- Clients Directory Table -->
    <div class="card-white rounded-2xl p-6">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse" id="clientsTable">
                <thead>
                    <tr class="border-b border-slate-100 text-[11px] font-bold uppercase text-slate-400">
                        <th class="pb-3 pr-4">Client</th>
                        <th class="pb-3 pr-4">Email &amp; Phone</th>
                        <th class="pb-3 pr-4">Product</th>
                        <th class="pb-3 pr-4">Plan</th>
                        <th class="pb-3 pr-4">Status</th>
                        <th class="pb-3 pr-4">Joined On</th>
                        <th class="pb-3 pr-4">Expiry Date</th>
                        <th class="pb-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($clients as $idx => $client)
                        @php
                            $slug = $client['product_slug'] ?? 'launchshop';
                            $badgeClasses = match ($slug) {
                                'whatsappbulk'    => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'website-builder' => 'bg-sky-50 text-sky-700 border-sky-200',
                                default           => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                            };
                            $avatarBg = match ($slug) {
                                'whatsappbulk'    => 'from-emerald-500 to-teal-600',
                                'website-builder' => 'from-sky-500 to-blue-600',
                                default           => 'from-indigo-500 to-violet-600',
                            };
                            $prodIcon = match ($slug) {
                                'whatsappbulk'    => 'message-square',
                                'website-builder' => 'layout',
                                default           => 'shopping-bag',
                            };
                            $isActive = strtolower($client['status'] ?? 'active') === 'active';
                            $initials = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $client['name'] ?? 'CL') ?: 'CL', 0, 2));
                            $searchBlob = strtolower(($client['name'] ?? '') . ' ' . ($client['contact'] ?? '') . ' ' . ($client['email'] ?? '') . ' ' . ($client['plan'] ?? '') . ' ' . ($client['product_name'] ?? ''));
                        @endphp
                        <tr class="client-row hover:bg-slate-50/80 transition-colors"
                            data-product="{{ $client['product_name'] }}"
                            data-search="{{ $searchBlob }}">
                            <td class="py-4 pr-4">
                                <div class="flex items-center space-x-3">
                                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br {{ $avatarBg }} text-white font-bold text-xs flex items-center justify-center shadow-sm flex-shrink-0">
                                        {{ $initials }}
                                    </div>
                                    <div>
                                        <p class="font-bold text-slate-900 leading-tight">{{ $client['name'] }}</p>
                                        <p class="text-[11px] text-slate-400 mt-0.5">{{ '@' . ($client['contact'] ?: 'client') }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 pr-4">
                                <p class="text-slate-600 font-mono text-[11px]">{{ $client['email'] }}</p>
                                @if(!empty($client['phone']) && $client['phone'] !== 'N/A')
                                    <p class="text-[11px] text-slate-400 mt-0.5">{{ $client['phone'] }}</p>
                                @endif
                            </td>
                            <td class="py-4 pr-4">
                                <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold border {{ $badgeClasses }} inline-flex items-center space-x-1.5">
                                    <i data-lucide="{{ $prodIcon }}" class="w-3 h-3"></i>
                                    <span>{{ $client['product_name'] }}</span>
                                </span>
                            </td>
                            <td class="py-4 pr-4">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700">
                                    {{ $client['plan'] }}
                                </span>
                            </td>
                            <td class="py-4 pr-4">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $isActive ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                    {{ $client['status'] }}
                                </span>
                            </td>
                            <td class="py-4 pr-4 text-slate-500 whitespace-nowrap">{{ $client['joined'] }}</td>
                            <td class="py-4 pr-4 whitespace-nowrap">
                                @if(!empty($client['is_expired']))
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-rose-50 text-rose-600 border border-rose-200">
                                        {{ $client['expiry_date'] }}
                                    </span>
                                @elseif(isset($client['days_left']) && $client['days_left'] !== null && $client['days_left'] <= 14)
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        {{ $client['expiry_date'] }}
                                    </span>
                                @else
                                    <span class="text-slate-600 font-medium">{{ $client['expiry_date'] ?? 'Not Set' }}</span>
                                @endif
                            </td>
                            <td class="py-4 text-right">
                                <button type="button" onclick="openManageClientModal({{ $idx }})"
                                        class="px-3.5 py-1.5 rounded-xl bg-slate-900 hover:bg-blue-600 text-white font-bold text-[11px] inline-flex items-center space-x-1.5 shadow-sm transition-all">
                                    <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                                    <span>Manage</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-10 text-center text-slate-400 text-xs font-medium">
                                No end-clients onboarded yet across your products. Click <strong>Add New Client</strong> to add one!
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('modals')
<!-- Manage / Client Details Modal -->
<div id="manageClientModal" class="fixed inset-0 z-[110] hidden bg-slate-950/75 backdrop-blur-sm flex items-center justify-center p-4" onclick="if (event.target === this) closeManageClientModal()">
    <div class="bg-white border border-slate-200 rounded-3xl max-w-2xl w-full shadow-2xl overflow-hidden animate-[fadeIn_0.15s_ease-out]">
        <!-- Dynamic Colored Banner -->
        <div id="mcBanner" class="bg-gradient-to-r from-indigo-600 via-blue-600 to-violet-600 px-6 py-6 text-white relative">
            <button type="button" onclick="closeManageClientModal()" class="absolute top-4 right-4 w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 flex items-center justify-center text-white transition-all">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>

            <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                <div id="mcAvatar" class="w-14 h-14 rounded-2xl bg-white/20 backdrop-blur border border-white/30 flex items-center justify-center text-xl font-extrabold tracking-tight flex-shrink-0">
                    CL
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center flex-wrap gap-2">
                        <h3 id="mcName" class="text-xl font-extrabold font-heading truncate">Client Name</h3>
                        <span id="mcStatusBadge" class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-emerald-400/20 text-emerald-100 border border-emerald-300/40">
                            Active
                        </span>
                    </div>
                    <p id="mcEmail" class="text-xs text-white/85 font-mono mt-0.5 truncate">client@example.com</p>
                    <div class="flex items-center flex-wrap gap-2 mt-2">
                        <span id="mcProductBadge" class="px-2.5 py-0.5 rounded-lg text-[11px] font-bold bg-white/15 border border-white/25 text-white">
                            Ecombuilder
                        </span>
                        <span id="mcExpiryPill" class="px-2.5 py-0.5 rounded-lg text-[11px] font-bold bg-black/20 text-white/95">
                            Expiry Countdown
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Body -->
        <div class="p-6 space-y-5 max-h-[75vh] overflow-y-auto">
            <!-- Key Highlight Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Plan &amp; Billing</p>
                    <p id="mcPlan" class="text-base font-extrabold text-slate-900 mt-1">Standard</p>
                    <p id="mcPrice" class="text-xs font-semibold text-blue-600 mt-0.5">—</p>
                </div>
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Joined / Start Date</p>
                    <p id="mcJoined" class="text-base font-extrabold text-slate-900 mt-1">—</p>
                    <p id="mcStartDate" class="text-xs text-slate-500 mt-0.5">Started: —</p>
                </div>
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Expiry Date</p>
                    <p id="mcExpiry" class="text-base font-extrabold text-slate-900 mt-1">—</p>
                    <p id="mcDaysLeft" class="text-xs font-semibold text-emerald-600 mt-0.5">—</p>
                </div>
            </div>

            <!-- Detailed Information Grid -->
            <div class="rounded-2xl border border-slate-200 overflow-hidden">
                <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-600">Complete Client Information</span>
                    <span id="mcClientId" class="text-[11px] font-mono text-slate-400">#ID</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 divide-y sm:divide-y-0 sm:divide-x divide-slate-100 text-xs">
                    <div class="p-4 space-y-3">
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-400 font-medium">Contact / Username</span>
                            <span id="mcContact" class="font-bold text-slate-800 text-right">—</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-400 font-medium">Phone Number</span>
                            <span id="mcPhone" class="font-semibold text-slate-800 text-right">—</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-400 font-medium">Business / Store</span>
                            <span id="mcCompany" class="font-semibold text-slate-800 text-right">—</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-400 font-medium">Domain / Handle</span>
                            <span id="mcDomain" class="font-mono text-[11px] font-semibold text-blue-600 text-right">—</span>
                        </div>
                    </div>
                    <div class="p-4 space-y-3 border-t sm:border-t-0 border-slate-100">
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-400 font-medium">Billing Cycle</span>
                            <span id="mcBillingTerm" class="font-bold text-slate-800 text-right">—</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-400 font-medium">Payment Method</span>
                            <span id="mcPaymentMethod" class="font-semibold text-slate-800 text-right">—</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-400 font-medium">Location / Zone</span>
                            <span id="mcLocation" class="font-semibold text-slate-800 text-right">—</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-400 font-medium">Tenant Database</span>
                            <span id="mcDbName" class="font-mono text-[11px] font-semibold text-slate-700 text-right">—</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end pt-1">
                <button type="button" onclick="closeManageClientModal()"
                        class="px-5 py-2.5 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold shadow-sm transition-all">
                    Close Details
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Add Client Modal -->
<div id="addClientModal" class="fixed inset-0 z-[100] hidden bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 max-w-md w-full shadow-2xl">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-lg font-bold text-slate-900 font-heading">Onboard New End-Client</h3>
            <button onclick="document.getElementById('addClientModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form action="{{ route('whitelabel.clients.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Client Full Name / Business Name</label>
                <input type="text" name="name" placeholder="John Doe / My Business Store" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-900">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Email Address</label>
                <input type="email" name="email" placeholder="client@example.com" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-900">
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Select SaaS Product</label>
                    <select name="product_id" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-900">
                        @foreach($products as $p)
                            <option value="{{ $p->id }}" {{ $p->slug === 'launchshop' ? 'selected' : '' }}>{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Subscription Plan</label>
                    <select name="plan" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-900">
                        <option value="Growth">Growth Plan</option>
                        <option value="Starter">Starter Plan</option>
                        <option value="Enterprise">Enterprise Plan</option>
                    </select>
                </div>
            </div>

            <div class="pt-4 flex items-center justify-end space-x-3">
                <button type="button" onclick="document.getElementById('addClientModal').classList.add('hidden')" class="px-4 py-2 text-xs font-semibold text-slate-500 hover:text-slate-800">Cancel</button>
                <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold shadow-md shadow-blue-600/30">Onboard Client</button>
            </div>
        </form>
    </div>
</div>
@endpush

@push('scripts')
<script>
const WL_CLIENTS = @json(array_values($clients));
let activeProductFilter = 'all';

function filterClientsByProduct(productName, btn) {
    activeProductFilter = productName;
    document.querySelectorAll('.product-filter-btn').forEach(el => {
        el.classList.remove('bg-slate-900', 'text-white', 'shadow-sm');
    });
    if (btn) {
        btn.classList.add('bg-slate-900', 'text-white', 'shadow-sm');
    }
    applyClientFilters();
}

function applyClientFilters() {
    const q = (document.getElementById('clientSearchInput')?.value || '').trim().toLowerCase();
    document.querySelectorAll('.client-row').forEach(row => {
        const prod = row.getAttribute('data-product') || '';
        const blob = row.getAttribute('data-search') || '';
        const matchesProduct = activeProductFilter === 'all' || prod === activeProductFilter;
        const matchesSearch = !q || blob.includes(q);
        row.style.display = (matchesProduct && matchesSearch) ? '' : 'none';
    });
}

function openManageClientModal(idx) {
    const client = WL_CLIENTS[idx];
    if (!client) return;

    const banner = document.getElementById('mcBanner');
    if (client.product_slug === 'whatsappbulk') {
        banner.className = 'bg-gradient-to-r from-emerald-600 via-teal-600 to-green-600 px-6 py-6 text-white relative';
    } else if (client.product_slug === 'website-builder') {
        banner.className = 'bg-gradient-to-r from-sky-600 via-blue-600 to-cyan-600 px-6 py-6 text-white relative';
    } else {
        banner.className = 'bg-gradient-to-r from-indigo-600 via-blue-600 to-violet-600 px-6 py-6 text-white relative';
    }

    const cleanName = (client.name || 'CL').replace(/[^A-Za-z0-9]/g, '') || 'CL';
    document.getElementById('mcAvatar').textContent = cleanName.substring(0, 2).toUpperCase();
    document.getElementById('mcName').textContent = client.name || 'Client';
    document.getElementById('mcEmail').textContent = client.email || 'N/A';
    document.getElementById('mcProductBadge').textContent = client.product_name || 'SaaS Product';
    document.getElementById('mcClientId').textContent = 'Client ID: ' + (client.id ?? '—');

    const statusBadge = document.getElementById('mcStatusBadge');
    const isActive = String(client.status || '').toLowerCase() === 'active';
    statusBadge.textContent = client.status || 'Active';
    statusBadge.className = isActive
        ? 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-emerald-400/25 text-emerald-50 border border-emerald-200/40'
        : 'px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-amber-400/25 text-amber-50 border border-amber-200/40';

    document.getElementById('mcPlan').textContent = client.plan || 'Standard';
    const priceVal = client.price !== null && client.price !== undefined && client.price !== ''
        ? '₹' + Number(client.price).toLocaleString('en-IN') + ' / ' + (client.billing_term || 'cycle')
        : (client.billing_term || 'Standard Plan');
    document.getElementById('mcPrice').textContent = priceVal;

    document.getElementById('mcJoined').textContent = client.joined || 'N/A';
    document.getElementById('mcStartDate').textContent = 'Start Date: ' + (client.start_date || client.joined || 'N/A');
    document.getElementById('mcExpiry').textContent = client.expiry_date || 'Not Set';

    const daysLeftEl = document.getElementById('mcDaysLeft');
    const expiryPillEl = document.getElementById('mcExpiryPill');
    if (client.days_left !== null && client.days_left !== undefined) {
        const d = Number(client.days_left);
        if (d < 0) {
            daysLeftEl.textContent = 'Expired ' + Math.abs(d) + ' day(s) ago';
            daysLeftEl.className = 'text-xs font-bold text-rose-600 mt-0.5';
            expiryPillEl.textContent = 'Expired (' + (client.expiry_date || '') + ')';
        } else if (d === 0) {
            daysLeftEl.textContent = 'Expires today';
            daysLeftEl.className = 'text-xs font-bold text-amber-600 mt-0.5';
            expiryPillEl.textContent = 'Expires Today';
        } else {
            daysLeftEl.textContent = d + ' day(s) remaining';
            daysLeftEl.className = d <= 14 ? 'text-xs font-bold text-amber-600 mt-0.5' : 'text-xs font-bold text-emerald-600 mt-0.5';
            expiryPillEl.textContent = d + ' Days Left';
        }
    } else {
        daysLeftEl.textContent = client.expiry_date === 'Lifetime / Unlimited' ? 'No Expiration Limit' : 'Ongoing Access';
        daysLeftEl.className = 'text-xs font-semibold text-slate-500 mt-0.5';
        expiryPillEl.textContent = 'Expires: ' + (client.expiry_date || 'Not Set');
    }

    document.getElementById('mcContact').textContent = client.contact || 'N/A';
    document.getElementById('mcPhone').textContent = client.phone || 'N/A';
    document.getElementById('mcCompany').textContent = client.company || client.name || 'N/A';
    document.getElementById('mcDomain').textContent = client.domain || 'Default Workspace';
    document.getElementById('mcBillingTerm').textContent = client.billing_term || 'Subscription';
    document.getElementById('mcPaymentMethod').textContent = client.payment_method || 'Portal';
    document.getElementById('mcLocation').textContent = client.location || 'India';
    document.getElementById('mcDbName').textContent = client.db_name || 'N/A';

    document.getElementById('manageClientModal').classList.remove('hidden');
}

function closeManageClientModal() {
    document.getElementById('manageClientModal').classList.add('hidden');
}
</script>
@endpush
@endsection
