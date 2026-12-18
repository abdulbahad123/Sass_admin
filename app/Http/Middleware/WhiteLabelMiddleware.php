<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class WhiteLabelMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login')->with('error', 'Please log in to access the White Label Dashboard.');
        }

        $user = Auth::user();

        $isAllowedRole = $user->isWhiteLabelAgency()
            || $user->isMasterAgency()
            || $user->isSuperAdmin()
            || ($user->isTeamMember() && $user->agency && $user->agency->type === 'white_label');

        if (!$isAllowedRole) {
            return redirect()->route('login')->with('error', 'Access Denied: White Label Agency permissions required.');
        }

        // Accurately resolve agency based on incoming host domain first, then user
        $agency = \App\Models\Agency::resolveCurrent($request, $user);
        if ($agency) {
            if ($agency->type !== 'master' && !session()->has('impersonator_user_id')) {
                $isSuspended = app(\App\Services\AgencyExpiryService::class)->checkAndEnforceAgencyStatus($agency);
                if ($isSuspended) {
                    Auth::logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                    return response()->view('whitelabel.suspended', compact('agency'), 403);
                }
            }

            if ($user->isTeamMember() && (int) $user->agency_id !== (int) $agency->id) {
                abort(403, 'Access Denied: You do not belong to this agency.');
            }

            $request->attributes->set('agency', $agency);
            view()->share('agency', $agency);
        }

        // Enforce sidebar/role-based permissions for White-Label Team Members
        if ($user->isTeamMember()) {
            if ($user->status !== 'active') {
                Auth::logout();
                return redirect()->route('login')->with('error', 'Your staff account is suspended or inactive.');
            }

            $routeName = (string) ($request->route()?->getName() ?? '');
            $permissionMap = [
                'whitelabel.dashboard'        => 'wl-dashboard',
                'whitelabel.clients.'         => 'wl-clients',
                'whitelabel.products.'        => 'wl-products',
                'whitelabel.subscriptions.'   => 'wl-subscriptions',
                'whitelabel.billing.'         => 'wl-subscriptions',
                'whitelabel.team.'            => 'wl-team',
                'whitelabel.activity-logs.'   => 'wl-activity-logs',
                'whitelabel.tickets.'         => 'wl-tickets',
                'whitelabel.website.'         => 'wl-website',
                'whitelabel.branding.'        => 'wl-branding',
                'whitelabel.ai-settings.'     => 'wl-ai-settings',
                'whitelabel.whatsapp-gateway.'=> 'wl-whatsapp-gateway',
            ];

            $requiredPerm = null;
            foreach ($permissionMap as $prefix => $permSlug) {
                if ($routeName === $prefix || str_starts_with($routeName, $prefix)) {
                    $requiredPerm = $permSlug;
                    break;
                }
            }

            if ($requiredPerm && !$user->canAccessMenu($requiredPerm)) {
                if ($routeName === 'whitelabel.dashboard') {
                    $fallbackRoutes = [
                        'wl-clients'          => 'whitelabel.clients.index',
                        'wl-products'         => 'whitelabel.products.index',
                        'wl-subscriptions'    => 'whitelabel.subscriptions.index',
                        'wl-tickets'          => 'whitelabel.tickets.index',
                        'wl-website'          => 'whitelabel.website.landing',
                        'wl-branding'         => 'whitelabel.branding.index',
                        'wl-ai-settings'      => 'whitelabel.ai-settings.index',
                        'wl-whatsapp-gateway' => 'whitelabel.whatsapp-gateway.index',
                        'wl-team'             => 'whitelabel.team.index',
                        'wl-activity-logs'    => 'whitelabel.activity-logs.index',
                    ];
                    foreach ($fallbackRoutes as $perm => $targetRoute) {
                        if ($user->canAccessMenu($perm)) {
                            return redirect()->route($targetRoute);
                        }
                    }
                }
                abort(403, 'Access Denied: Your assigned role does not have permission to access this section.');
            }
        }

        return $next($request);
    }
}
