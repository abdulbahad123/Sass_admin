<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Services\AgencyExpiryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AgencyExpiryController extends Controller
{
    protected AgencyExpiryService $expiryService;

    public function __construct(AgencyExpiryService $expiryService)
    {
        $this->expiryService = $expiryService;
    }

    /**
     * Display the White-Label Expiry & Storage Management Dashboard.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        if (!$user->canAccessMenu(['view-agencies', 'view-subscriptions']) && !$user->isSuperAdmin()) {
            abort(403, 'Access Denied: You do not have permission to view white-label expiry and storage analytics.');
        }

        // Fetch all white-label agencies (exclude master/super-admin agency)
        $query = Agency::where('type', '!=', 'master')
            ->with(['subscription.plan', 'products']);

        // Optional search filter
        $search = trim((string)$request->input('search', ''));
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('owner_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('custom_domain', 'like', "%{$search}%")
                  ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        $allAgencies = $query->orderBy('id', 'desc')->get();

        // Calculate real-time expiry and storage metrics for each agency
        $enrichedAgencies = [];
        $totalWhitelabels = 0;
        $expiringSoonCount = 0;
        $expiredCount = 0;
        $suspendedCount = 0;
        $onHoldCount = 0;
        $alertsDueCount = 0;
        $totalStorageBytes = 0;

        foreach ($allAgencies as $agency) {
            $expiry = $this->expiryService->calculateAgencyExpiry($agency);
            $storage = $this->expiryService->calculateStorageConsumption($agency);
            $pricing = $this->expiryService->calculateAgencyRenewalPrice($agency, $storage);

            $totalWhitelabels++;
            if ($agency->status === 'suspended') {
                $suspendedCount++;
            }
            if ($expiry['billing_hold']) {
                $onHoldCount++;
            }
            if ($expiry['is_expired']) {
                $expiredCount++;
            } elseif ($expiry['is_expiring_soon']) {
                $expiringSoonCount++;
            }

            if ($expiry['is_alert_due'] && $agency->status !== 'suspended') {
                $alertsDueCount++;
            }

            $totalStorageBytes += ($storage['total_size_mb'] * 1024 * 1024);

            $enrichedAgencies[] = (object) [
                'agency'  => $agency,
                'expiry'  => $expiry,
                'storage' => $storage,
                'pricing' => $pricing,
            ];
        }

        // Apply Tab / Status Filter
        $filter = $request->input('filter', 'all');
        if ($filter === 'expiring_soon') {
            $enrichedAgencies = array_filter($enrichedAgencies, fn($item) => $item->expiry['is_expiring_soon']);
        } elseif ($filter === 'expired') {
            $enrichedAgencies = array_filter($enrichedAgencies, fn($item) => $item->expiry['is_expired']);
        } elseif ($filter === 'suspended') {
            $enrichedAgencies = array_filter($enrichedAgencies, fn($item) => $item->agency->status === 'suspended');
        } elseif ($filter === 'on_hold') {
            $enrichedAgencies = array_filter($enrichedAgencies, fn($item) => $item->expiry['billing_hold']);
        } elseif ($filter === 'alert_due') {
            $enrichedAgencies = array_filter($enrichedAgencies, fn($item) => $item->expiry['is_alert_due'] && $item->agency->status !== 'suspended');
        } elseif ($filter === 'high_storage') {
            $enrichedAgencies = array_filter($enrichedAgencies, fn($item) => $item->storage['percent_used'] >= 75);
        }

        // Sort: alert due and expiring soon first
        usort($enrichedAgencies, function ($a, $b) {
            if ($a->expiry['is_alert_due'] !== $b->expiry['is_alert_due']) {
                return $a->expiry['is_alert_due'] ? -1 : 1;
            }
            return $a->expiry['days_left'] <=> $b->expiry['days_left'];
        });

        $totalStorageFormatted = $totalStorageBytes >= 1073741824 
            ? number_format($totalStorageBytes / 1073741824, 2) . ' GB'
            : number_format($totalStorageBytes / 1048576, 1) . ' MB';

        $metrics = [
            'total_whitelabels'       => $totalWhitelabels,
            'expiring_soon_count'     => $expiringSoonCount,
            'expired_count'           => $expiredCount,
            'suspended_count'         => $suspendedCount,
            'on_hold_count'           => $onHoldCount,
            'alerts_due_count'        => $alertsDueCount,
            'total_storage_formatted' => $totalStorageFormatted,
        ];

        // Paginate enriched agencies (10 per page) preserving filter and search parameters
        $perPage = 10;
        $currentPage = \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage();
        $totalItems = count($enrichedAgencies);
        $currentPageItems = array_slice($enrichedAgencies, ($currentPage - 1) * $perPage, $perPage);
        $enrichedAgencies = new \Illuminate\Pagination\LengthAwarePaginator(
            $currentPageItems,
            $totalItems,
            $perPage,
            $currentPage,
            ['path' => \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPath(), 'query' => $request->query()]
        );

        $tab = $request->input('tab', 'overview');

        $editorSettings = [
            'whatsapp_template'     => \App\Models\Setting::get('expiry_alert_whatsapp_template', ''),
            'email_subject'         => \App\Models\Setting::get('expiry_alert_email_subject', ''),
            'email_template'        => \App\Models\Setting::get('expiry_alert_email_template', ''),
            'storage_40_multiplier' => \App\Models\Setting::get('expiry_storage_40_multiplier', '2'),
            'storage_80_multiplier' => \App\Models\Setting::get('expiry_storage_80_multiplier', '3'),
        ];

        return view('admin.agencies.expiring', compact('enrichedAgencies', 'metrics', 'filter', 'search', 'tab', 'editorSettings'));
    }

    /**
     * Save Expiry Editor template formats and storage dynamic pricing rules.
     */
    public function saveSettings(Request $request)
    {
        $user = Auth::user();
        if (!$user->canAccessMenu(['view-agencies', 'manage-agencies']) && !$user->isSuperAdmin()) {
            abort(403);
        }

        \App\Models\Setting::set('expiry_alert_whatsapp_template', (string)$request->input('whatsapp_template', ''));
        \App\Models\Setting::set('expiry_alert_email_subject', (string)$request->input('email_subject', ''));
        \App\Models\Setting::set('expiry_alert_email_template', (string)$request->input('email_template', ''));
        \App\Models\Setting::set('expiry_storage_40_multiplier', (string)$request->input('storage_40_multiplier', '2'));
        \App\Models\Setting::set('expiry_storage_80_multiplier', (string)$request->input('storage_80_multiplier', '3'));

        return redirect()->route('admin.agencies.expiring', ['tab' => 'editor'])->with('success', 'Expiry Alert formats and Dynamic Pricing multipliers updated successfully!');
    }

    /**
     * Save custom pricing or custom message for a specific whitelabel agency.
     */
    public function saveCustomPricing(Request $request, Agency $agency): JsonResponse
    {
        $user = Auth::user();
        if (!$user->canAccessMenu(['view-agencies', 'manage-agencies']) && !$user->isSuperAdmin()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $customPrice = $request->input('custom_renewal_price');
        $customMsg = $request->input('custom_expiry_message');

        if ($customPrice !== null) {
            \App\Models\Setting::set("agency_{$agency->id}_custom_price", $customPrice);
            try {
                if (\Illuminate\Support\Facades\Schema::hasColumn('agencies', 'custom_renewal_price')) {
                    $agency->update(['custom_renewal_price' => $customPrice ?: null]);
                }
            } catch (\Throwable $e) {}
        }

        if ($customMsg !== null) {
            \App\Models\Setting::set("agency_{$agency->id}_custom_message", $customMsg);
            try {
                if (\Illuminate\Support\Facades\Schema::hasColumn('agencies', 'custom_expiry_message')) {
                    $agency->update(['custom_expiry_message' => $customMsg ?: null]);
                }
            } catch (\Throwable $e) {}
        }

        return response()->json([
            'success' => true,
            'message' => "Custom pricing settings updated for {$agency->name}.",
        ]);
    }

    /**
     * Dispatch Instant Multi-Channel Expiry Alert (WhatsApp + Email) for a specific Agency.
     */
    public function sendAlert(Request $request, Agency $agency): JsonResponse
    {
        $user = Auth::user();
        if (!$user->canAccessMenu(['view-agencies', 'manage-agencies', 'view-subscriptions']) && !$user->isSuperAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action.'
            ], 403);
        }

        try {
            $options = [];
            if ($request->filled('custom_price')) {
                $options['custom_price'] = (float)$request->input('custom_price');
            }
            if ($request->filled('custom_message')) {
                $options['custom_message'] = trim((string)$request->input('custom_message'));
            }

            $result = $this->expiryService->sendExpiryAlert($agency, $options);

            return response()->json([
                'success'           => $result['success'],
                'whatsapp_sent'     => $result['whatsapp_sent'],
                'email_sent'        => $result['email_sent'],
                'phone'             => $result['phone'],
                'email'             => $result['email'],
                'sent_at'           => $result['sent_at'],
                'message'           => $result['success'] 
                    ? "Alert successfully dispatched to {$agency->name} via " . ($result['whatsapp_sent'] ? 'WhatsApp ' : '') . ($result['email_sent'] ? 'and Email' : '') . "!"
                    : "Could not deliver alert. Please verify the agency's phone/email and gateway settings.",
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'error'   => $e->getMessage(),
                'message' => 'Failed to send alert: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Trigger Batch Daily Expiry Alerts for All Eligible White-Label Agencies.
     */
    public function triggerDailyAlerts(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user->canAccessMenu(['view-agencies', 'manage-agencies']) && !$user->isSuperAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action.'
            ], 403);
        }

        try {
            $batchResult = $this->expiryService->triggerBatchAlerts();
            $autoSuspended = $batchResult['auto_suspended_count'] ?? 0;

            return response()->json([
                'success'              => true,
                'alerts_sent'          => $batchResult['alerts_sent'],
                'skipped'              => $batchResult['skipped'],
                'auto_suspended_count' => $autoSuspended,
                'total_agencies'       => $batchResult['total_agencies'],
                'message'              => "Daily check complete: {$batchResult['alerts_sent']} alert(s) dispatched, {$autoSuspended} auto-suspended (>2d expired), {$batchResult['skipped']} skipped.",
                'details'              => $batchResult['details'],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'error'   => $e->getMessage(),
                'message' => 'Batch alert trigger failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update storage limit for an agency.
     */
    public function updateStorageLimit(Request $request, Agency $agency): JsonResponse
    {
        $user = Auth::user();
        if (!$user->canAccessMenu(['manage-agencies']) && !$user->isSuperAdmin()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'storage_limit_mb' => 'required|numeric|min:500|max:1048576',
        ]);

        $agency->update([
            'storage_limit_mb' => $validated['storage_limit_mb'],
        ]);

        return response()->json([
            'success' => true,
            'message' => "Storage quota updated to {$validated['storage_limit_mb']} MB for {$agency->name}.",
        ]);
    }

    /**
     * Suspend or Unsuspend (Activate / Re-suspend) an agency.
     */
    public function toggleSuspend(Request $request, Agency $agency): JsonResponse
    {
        $user = Auth::user();
        if (!$user->canAccessMenu(['manage-agencies', 'edit-agencies']) && !$user->isSuperAdmin()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        if ($agency->status === 'suspended') {
            $res = $this->expiryService->unsuspendAgency($agency, true);
            $msg = "Agency '{$agency->name}' reactivated successfully." . ($res['hold_auto_enabled'] ? ' Billing Hold was automatically enabled since its plan is >2 days past expiry.' : '');
            $newStatus = 'active';
        } else {
            $this->expiryService->suspendAgency($agency, 'manual', false);
            $msg = "Agency '{$agency->name}' has been suspended. Its white-label site and dashboard are now offline.";
            $newStatus = 'suspended';
        }

        return response()->json([
            'success' => true,
            'status'  => $newStatus,
            'message' => $msg,
        ]);
    }

    /**
     * Place an agency on Billing Hold (prevents >2-day post-expiry auto-suspension).
     */
    public function setBillingHold(Request $request, Agency $agency): JsonResponse
    {
        $user = Auth::user();
        if (!$user->canAccessMenu(['manage-agencies', 'edit-agencies']) && !$user->isSuperAdmin()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'hold_until' => 'nullable|date',
            'reason'     => 'nullable|string|max:255',
        ]);

        $this->expiryService->setBillingHold(
            $agency,
            $validated['hold_until'] ?? null,
            $validated['reason'] ?? null
        );

        return response()->json([
            'success' => true,
            'message' => "Billing Hold enabled for '{$agency->name}'. It will not auto-suspend even if expired past 2 days.",
        ]);
    }

    /**
     * Release an agency's Billing Hold.
     */
    public function releaseBillingHold(Request $request, Agency $agency): JsonResponse
    {
        $user = Auth::user();
        if (!$user->canAccessMenu(['manage-agencies', 'edit-agencies']) && !$user->isSuperAdmin()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $res = $this->expiryService->releaseBillingHold($agency, true);
        $msg = "Billing Hold released for '{$agency->name}'." . ($res['auto_suspended'] ? ' Because it is >2 days past expiry, it has been auto-suspended.' : '');

        return response()->json([
            'success'        => true,
            'auto_suspended' => $res['auto_suspended'],
            'message'        => $msg,
        ]);
    }

    /**
     * Renew an agency's subscription (monthly, 6_months, yearly) and reactivate it.
     */
    public function renewSubscription(Request $request, Agency $agency): JsonResponse
    {
        $user = Auth::user();
        if (!$user->canAccessMenu(['manage-agencies', 'edit-agencies']) && !$user->isSuperAdmin()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'billing_cycle' => 'required|in:monthly,6_months,half_yearly,yearly,custom',
            'amount'        => 'nullable|numeric|min:0',
            'starts_at'     => 'nullable|date',
            'ends_at'       => 'nullable|date|after_or_equal:starts_at|required_if:billing_cycle,custom',
        ]);

        $res = $this->expiryService->renewAgencySubscription(
            $agency,
            $validated['billing_cycle'],
            isset($validated['amount']) ? (float) $validated['amount'] : null,
            $validated['starts_at'] ?? null,
            $validated['ends_at'] ?? null
        );

        return response()->json([
            'success' => true,
            'ends_at' => $res['ends_at']->format('d M, Y'),
            'message' => "Renewed '{$agency->name}' ({$res['billing_cycle']}) until {$res['ends_at']->format('d M, Y')}. Agency is active!",
        ]);
    }
}

