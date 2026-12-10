<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Temporarily Suspended - {{ $agency->name ?? 'Platform' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="min-h-screen bg-slate-950 text-slate-200 flex items-center justify-center p-4">
    <div class="max-w-lg w-full bg-slate-900/90 border border-rose-500/30 rounded-3xl p-8 sm:p-10 text-center shadow-2xl relative overflow-hidden">
        <div class="absolute top-0 left-0 right-0 h-1.5 bg-gradient-to-r from-rose-500 via-amber-500 to-rose-600"></div>

        <div class="w-16 h-16 mx-auto mb-5 rounded-2xl bg-rose-500/15 border border-rose-500/30 flex items-center justify-center text-rose-400">
            <i class="fas fa-ban text-2xl"></i>
        </div>

        <span class="inline-block px-3 py-1 rounded-full bg-rose-500/15 border border-rose-500/30 text-rose-300 text-[11px] font-bold uppercase tracking-wider mb-3">
            Site Temporarily Unavailable
        </span>

        <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight mb-3">
            Service Suspended
        </h1>

        <p class="text-sm text-slate-300 leading-relaxed mb-6">
            The portal for <strong class="text-white">{{ $agency->name ?? 'this agency' }}</strong> is currently suspended because the subscription grace period has expired or the account has been placed on hold by the administrator.
        </p>

        <div class="bg-slate-950/70 border border-slate-800 rounded-2xl p-4 text-xs text-slate-400 space-y-1.5 mb-6">
            <p class="font-semibold text-slate-200">Are you the site owner?</p>
            <p>Please renew your subscription or request a billing hold with platform support to restore immediate access.</p>
            @if(!empty($agency->contact_email) || !empty($agency->email))
                <p class="pt-1 text-slate-300">
                    Contact: <span class="text-indigo-400 font-semibold">{{ $agency->contact_email ?? $agency->email }}</span>
                </p>
            @endif
        </div>

        <p class="text-[11px] text-slate-500">
            HTTP 503 &bull; Access Restricted Pending Renewal
        </p>
    </div>
</body>
</html>
