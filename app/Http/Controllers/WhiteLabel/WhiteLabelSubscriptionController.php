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

        $daysRemaining = null;
        $totalDays = null;
        $progressPercent = 0;
        $isExpired = false;

        if ($currentSubscription && $currentSubscription->ends_at) {
            $now = now()->startOfDay();
            $end = $currentSubscription->ends_at->copy()->startOfDay();
            $daysRemaining = (int) $now->diffInDays($end, false);
            $isExpired = $daysRemaining < 0;

            if ($currentSubscription->starts_at) {
                $start = $currentSubscription->starts_at->copy()->startOfDay();
                $totalDays = max(1, (int) $start->diffInDays($end, false));
                $elapsedDays = max(0, min($totalDays, (int) $start->diffInDays($now, false)));
                $progressPercent = (int) round((($totalDays - $elapsedDays) / $totalDays) * 100);
            } else {
                $progressPercent = $isExpired ? 0 : 100;
            }
        }

        $enabledProducts = $agency->enabled_products;

        return view('whitelabel.subscriptions.index', compact(
            'user',
            'agency',
            'subscriptions',
            'currentSubscription',
            'daysRemaining',
            'totalDays',
            'progressPercent',
            'isExpired',
            'enabledProducts'
        ));
    }
}
