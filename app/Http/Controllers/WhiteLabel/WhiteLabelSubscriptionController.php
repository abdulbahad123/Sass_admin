<?php

namespace App\Http\Controllers\WhiteLabel;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WhiteLabelSubscriptionController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $agency = Agency::resolveCurrent($request, $user);

        if (!$agency) {
            return redirect()->route('whitelabel.dashboard')->with('error', 'Agency profile not found.');
        }

        $subscriptions = Subscription::with(['plan'])
            ->where('agency_id', $agency->id)
            ->orderByDesc('id')
            ->get();

        $currentSubscription = $subscriptions->firstWhere('status', 'active') ?? $subscriptions->first();

        $resolvePeriodDates = function ($sub) use ($agency) {
            $start = $sub->starts_at
                ? $sub->starts_at->copy()
                : ($agency->created_at ? $agency->created_at->copy() : now());
            $end = $sub->ends_at ? $sub->ends_at->copy() : null;
            $isCalculated = false;

            if (!$end) {
                $cycle = strtolower(trim((string) ($sub->billing_cycle ?? 'yearly')));
                if (str_contains($cycle, 'year') || str_contains($cycle, 'annual')) {
                    $end = $start->copy()->addYear();
                    $isCalculated = true;
                } elseif (str_contains($cycle, 'month')) {
                    $end = $start->copy()->addMonth();
                    $isCalculated = true;
                } elseif (str_contains($cycle, 'quarter')) {
                    $end = $start->copy()->addMonths(3);
                    $isCalculated = true;
                } elseif (str_contains($cycle, 'half')) {
                    $end = $start->copy()->addMonths(6);
                    $isCalculated = true;
                } elseif (str_contains($cycle, 'week')) {
                    $end = $start->copy()->addWeek();
                    $isCalculated = true;
                }
            }

            return [$start, $end, $isCalculated];
        };

        foreach ($subscriptions as $sub) {
            [$sDate, $eDate, $isCalc] = $resolvePeriodDates($sub);
            $sub->effective_starts_at = $sDate;
            $sub->effective_ends_at = $eDate;
            $sub->is_calculated_expiry = $isCalc;
        }

        $effectiveStartDate = null;
        $effectiveEndDate = null;
        $isCalculatedExpiry = false;
        $daysRemaining = null;
        $totalDays = null;
        $progressPercent = 0;
        $isExpired = false;

        if ($currentSubscription) {
            $effectiveStartDate = $currentSubscription->effective_starts_at;
            $effectiveEndDate = $currentSubscription->effective_ends_at;
            $isCalculatedExpiry = (bool) $currentSubscription->is_calculated_expiry;

            if ($effectiveEndDate) {
                $now = now()->startOfDay();
                $end = $effectiveEndDate->copy()->startOfDay();
                $daysRemaining = (int) $now->diffInDays($end, false);
                $isExpired = $daysRemaining < 0;

                if ($effectiveStartDate) {
                    $start = $effectiveStartDate->copy()->startOfDay();
                    $totalDays = max(1, (int) $start->diffInDays($end, false));
                    $elapsedDays = max(0, min($totalDays, (int) $start->diffInDays($now, false)));
                    $progressPercent = (int) round((($totalDays - $elapsedDays) / $totalDays) * 100);
                } else {
                    $progressPercent = $isExpired ? 0 : 100;
                }
            }
        }

        $enabledProducts = $agency->enabled_products;

        return view('whitelabel.subscriptions.index', compact(
            'user',
            'agency',
            'subscriptions',
            'currentSubscription',
            'effectiveStartDate',
            'effectiveEndDate',
            'isCalculatedExpiry',
            'daysRemaining',
            'totalDays',
            'progressPercent',
            'isExpired',
            'enabledProducts'
        ));
    }
}
