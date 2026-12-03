@extends('layouts.whitelabel')

@section('title', 'Team Members - Coming Soon')

@section('content')
<div class="min-h-[68vh] flex items-center justify-center">
    <div class="card-white rounded-3xl p-8 sm:p-12 max-w-xl w-full text-center border border-slate-200 shadow-lg relative overflow-hidden">
        <div class="absolute -top-16 -right-16 w-48 h-48 rounded-full bg-blue-500/10 blur-2xl pointer-events-none"></div>
        <div class="absolute -bottom-16 -left-16 w-48 h-48 rounded-full bg-indigo-500/10 blur-2xl pointer-events-none"></div>

        <div class="relative space-y-5">
            <div class="w-16 h-16 mx-auto rounded-2xl bg-gradient-to-br from-blue-600 to-indigo-600 text-white flex items-center justify-center shadow-lg shadow-blue-600/25">
                <i data-lucide="users" class="w-8 h-8"></i>
            </div>

            <div class="inline-flex items-center space-x-2 px-3.5 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-700 text-[11px] font-extrabold uppercase tracking-wider">
                <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                <span>Coming Soon</span>
            </div>

            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 font-heading">
                Team Members &amp; Role Access
            </h2>

            <p class="text-xs sm:text-sm text-slate-500 leading-relaxed max-w-md mx-auto">
                We are building multi-user staff accounts, granular role permissions, and activity audit controls for your White-Label agency. This feature will be available soon.
            </p>

            <div class="pt-3 flex items-center justify-center gap-3">
                <a href="{{ route('whitelabel.dashboard') }}"
                   class="px-5 py-2.5 bg-slate-900 hover:bg-blue-600 text-white rounded-xl text-xs font-bold shadow-md transition-all inline-flex items-center space-x-1.5">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    <span>Back to Dashboard</span>
                </a>
                <a href="{{ route('whitelabel.clients.index') }}"
                   class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition-all inline-flex items-center space-x-1.5">
                    <i data-lucide="users" class="w-4 h-4"></i>
                    <span>View Clients</span>
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
