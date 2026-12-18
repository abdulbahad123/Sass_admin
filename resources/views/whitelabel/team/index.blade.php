@extends('layouts.whitelabel')

@section('title', 'Team Members & Roles')

@section('content')
<div class="space-y-6">

    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center justify-between">
            <div class="flex items-center space-x-2">
                <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600"></i>
                <span>{{ session('error') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-800"><i data-lucide="x" class="w-4 h-4"></i></button>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
            <p class="font-bold">Please fix the following errors:</p>
            <ul class="list-disc list-inside space-y-0.5 pl-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-slate-900 font-heading">Team Members &amp; Role Access</h2>
            <p class="text-xs text-slate-500 mt-0.5">Create sidebar-based roles and invite staff members for <strong>{{ $agency->name }}</strong>.</p>
        </div>
        <div class="flex items-center space-x-2.5">
            <button type="button" onclick="openCreateRoleModal()"
                    class="px-4 py-2.5 bg-slate-800 hover:bg-slate-900 text-white rounded-xl text-xs font-bold shadow-sm flex items-center space-x-2 transition-all">
                <i data-lucide="shield" class="w-4 h-4"></i>
                <span>Create Role</span>
            </button>
            <button type="button" onclick="openInviteMemberModal()"
                    class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold shadow-lg shadow-blue-600/25 flex items-center space-x-2 transition-all">
                <i data-lucide="user-plus" class="w-4 h-4"></i>
                <span>Invite Member</span>
            </button>
        </div>
    </div>

    <!-- Tabs -->
    <div class="flex items-center space-x-2 border-b border-slate-200">
        <button type="button" onclick="switchWlTeamTab('members')" id="wlMembersTab"
                class="px-4 py-2.5 text-xs sm:text-sm font-bold border-b-2 border-blue-600 text-blue-600 transition-colors">
            Team Members ({{ $members->count() }})
        </button>
        <button type="button" onclick="switchWlTeamTab('roles')" id="wlRolesTab"
                class="px-4 py-2.5 text-xs sm:text-sm font-semibold border-b-2 border-transparent text-slate-500 hover:text-slate-700 transition-colors">
            Roles &amp; Sidebar Permissions ({{ $roles->count() }})
        </button>
    </div>

    <!-- Members Tab -->
    <div id="wlMembersView">
        <div class="card-white rounded-2xl overflow-hidden border border-slate-200">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200">
                        <tr class="text-[11px] font-bold uppercase tracking-wider text-slate-600">
                            <th class="px-6 py-3.5">Member</th>
                            <th class="px-6 py-3.5">Email Address</th>
                            <th class="px-6 py-3.5">Assigned Role</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($members as $member)
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-9 h-9 rounded-xl bg-blue-50 text-blue-700 font-extrabold flex items-center justify-center border border-blue-100 shrink-0">
                                            {{ strtoupper(substr($member->name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <div class="font-bold text-slate-900">{{ $member->name }}</div>
                                            @if(!empty($member->designation))
                                                <div class="text-[11px] text-slate-500">{{ $member->designation }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-slate-600 font-mono text-[11px]">{{ $member->email }}</td>
                                <td class="px-6 py-4">
                                    @if($member->role === 'white_label_agency')
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-indigo-100 text-indigo-700 uppercase">
                                            Agency Owner (Full Access)
                                        </span>
                                    @elseif($member->roles->isNotEmpty())
                                        <div class="flex flex-wrap gap-1">
                                            @foreach($member->roles as $r)
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-700">
                                                    {{ $r->name }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-slate-400 italic">No Role Assigned</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $member->status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                        {{ ucfirst($member->status ?? 'active') }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right whitespace-nowrap">
                                    @if($member->role === 'team_member' && $member->id !== auth()->id())
                                        <div class="inline-flex items-center space-x-1.5">
                                            <button type="button"
                                                    onclick="openEditMemberModal({{ json_encode([
                                                        'id' => $member->id,
                                                        'name' => $member->name,
                                                        'designation' => $member->designation,
                                                        'status' => $member->status,
                                                        'role_id' => $member->roles->first()?->id,
                                                    ]) }})"
                                                    class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-blue-50 text-blue-700 font-semibold text-xs border border-slate-200 transition">
                                                Edit
                                            </button>
                                            <form action="{{ route('whitelabel.team.destroy', $member) }}" method="POST" onsubmit="return confirm('Remove team member {{ addslashes($member->name) }}?');" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold text-xs border border-rose-200 transition">
                                                    Remove
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-[11px] text-slate-400">Primary Owner</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-slate-500">
                                    No team members found yet. Create a role and invite your staff.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Roles Tab -->
    <div id="wlRolesView" class="hidden">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse($roles as $role)
                <div class="card-white rounded-2xl p-5 border border-slate-200 flex flex-col justify-between space-y-4">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h3 class="text-base font-bold text-slate-900 font-heading">{{ $role->name }}</h3>
                                <p class="text-xs text-slate-500 mt-0.5">{{ $role->description ?: 'Custom sidebar access role' }}</p>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 shrink-0">
                                {{ $role->users_count ?? 0 }} member(s)
                            </span>
                        </div>

                        @php
                            $sidebarPerms = $role->permissions->where('category', 'whitelabel');
                            $prodPerms = $role->permissions->where('category', 'whitelabel_product');
                        @endphp
                        <div>
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2">
                                Allowed Sidebar Menus ({{ $sidebarPerms->count() }})
                            </span>
                            <div class="flex flex-wrap gap-1.5">
                                @forelse($sidebarPerms as $perm)
                                    <span class="px-2 py-0.5 rounded-lg text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-100">
                                        {{ $perm->name }}
                                    </span>
                                @empty
                                    <span class="text-xs text-slate-400">No sidebar access</span>
                                @endforelse
                            </div>
                        </div>
                        <div>
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2">
                                Allowed Products ({{ $prodPerms->count() }})
                            </span>
                            <div class="flex flex-wrap gap-1.5">
                                @forelse($prodPerms as $pPerm)
                                    <span class="px-2 py-0.5 rounded-lg text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-100">
                                        {{ $pPerm->name }}
                                    </span>
                                @empty
                                    <span class="text-xs text-slate-400">No product access</span>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center space-x-2">
                        <button type="button"
                                onclick="openEditRoleModal({{ json_encode([
                                    'id' => $role->id,
                                    'name' => $role->name,
                                    'description' => $role->description,
                                    'permission_ids' => $role->permissions->pluck('id')->values(),
                                ]) }})"
                                class="flex-1 px-3 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-xs border border-blue-200 transition">
                            Edit Permissions
                        </button>
                        <form action="{{ route('whitelabel.team.roles.destroy', $role) }}" method="POST" onsubmit="return confirm('Delete role {{ addslashes($role->name) }}?');" class="flex-1">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-xs border border-rose-200 transition">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="col-span-full card-white rounded-2xl p-10 text-center border border-slate-200 space-y-3">
                    <p class="text-sm font-bold text-slate-700">No roles created yet</p>
                    <p class="text-xs text-slate-500">Create your first role (e.g. Support Agent, Website Editor, Client Manager) by selecting which sidebar menus they can access.</p>
                    <button type="button" onclick="openCreateRoleModal()" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold inline-flex items-center space-x-1.5">
                        <i data-lucide="shield" class="w-4 h-4"></i>
                        <span>Create First Role</span>
                    </button>
                </div>
            @endforelse
        </div>
    </div>

</div>
@endsection

@push('modals')
<!-- Invite Team Member Modal -->
<div id="wlCreateMemberModal" class="fixed inset-0 z-[100] hidden bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 max-w-lg w-full shadow-2xl">
        <div class="flex items-center justify-between mb-5">
            <h3 class="text-lg font-bold text-slate-900 font-heading">Invite Team Member</h3>
            <button type="button" onclick="document.getElementById('wlCreateMemberModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        @if($roles->isEmpty())
            <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs space-y-2 mb-4">
                <p class="font-bold">Create a role first</p>
                <p>You need at least one role before inviting a team member so their sidebar access can be assigned.</p>
                <button type="button" onclick="document.getElementById('wlCreateMemberModal').classList.add('hidden'); openCreateRoleModal();" class="px-3 py-1.5 bg-amber-600 text-white rounded-lg font-bold text-xs">
                    Create Role Now
                </button>
            </div>
        @endif

        <form action="{{ route('whitelabel.team.store') }}" method="POST" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Full Name</label>
                    <input type="text" name="name" placeholder="Rahul Verma" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-900">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Designation (Optional)</label>
                    <input type="text" name="designation" placeholder="e.g. Support Executive" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-900">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Email Address</label>
                <input type="email" name="email" placeholder="staff@yourdomain.com" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-900">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Password</label>
                    <input type="password" name="password" minlength="6" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-900">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Assign Role</label>
                    <select name="role_id" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-900">
                        <option value="">Select a role...</option>
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}">{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="pt-4 flex items-center justify-end space-x-3">
                <button type="button" onclick="document.getElementById('wlCreateMemberModal').classList.add('hidden')" class="px-4 py-2 text-xs font-semibold text-slate-500 hover:text-slate-800">Cancel</button>
                <button type="submit" {{ $roles->isEmpty() ? 'disabled' : '' }} class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white rounded-xl text-xs font-bold shadow-lg shadow-blue-600/25">Add Team Member</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Team Member Modal -->
<div id="wlEditMemberModal" class="fixed inset-0 z-[100] hidden bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 max-w-lg w-full shadow-2xl">
        <div class="flex items-center justify-between mb-5">
            <h3 class="text-lg font-bold text-slate-900 font-heading">Edit Team Member</h3>
            <button type="button" onclick="document.getElementById('wlEditMemberModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form id="wlEditMemberForm" action="" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Full Name</label>
                    <input type="text" id="wl_em_name" name="name" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-900">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Designation</label>
                    <input type="text" id="wl_em_designation" name="designation" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-900">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Role</label>
                    <select id="wl_em_role_id" name="role_id" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-900">
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}">{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Status</label>
                    <select id="wl_em_status" name="status" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-900">
                        <option value="active">Active</option>
                        <option value="suspended">Suspended</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Reset Password (Optional)</label>
                <input type="password" name="password" placeholder="Leave blank to keep current password" minlength="6" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-900">
            </div>

            <div class="pt-4 flex items-center justify-end space-x-3">
                <button type="button" onclick="document.getElementById('wlEditMemberModal').classList.add('hidden')" class="px-4 py-2 text-xs font-semibold text-slate-500 hover:text-slate-800">Cancel</button>
                <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold shadow-lg shadow-blue-600/25">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- Create Role Modal -->
<div id="wlCreateRoleModal" class="fixed inset-0 z-[100] hidden bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 max-w-2xl w-full shadow-2xl overflow-y-auto max-h-[90vh]">
        <div class="flex items-center justify-between mb-5">
            <div>
                <h3 class="text-lg font-bold text-slate-900 font-heading">Create Role</h3>
                <p class="text-xs text-slate-500">Select which sidebar navigation sections this role can access.</p>
            </div>
            <button type="button" onclick="document.getElementById('wlCreateRoleModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form action="{{ route('whitelabel.team.roles.store') }}" method="POST" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Role Name</label>
                    <input type="text" name="name" placeholder="e.g. Support Agent" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-900">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Description (Optional)</label>
                    <input type="text" name="description" placeholder="Handles client tickets & onboarding" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-900">
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between mb-2">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Sidebar Navigation Permissions</label>
                    <button type="button" onclick="toggleAllPerms('create-perm-checkbox')" class="text-[11px] font-bold text-blue-600 hover:underline">Select / Clear All</button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 max-h-60 overflow-y-auto border border-slate-200 rounded-2xl p-4 bg-slate-50">
                    @foreach($permissions as $perm)
                        <label class="flex items-start space-x-2.5 p-2.5 rounded-xl bg-white border border-slate-200/80 hover:border-blue-300 cursor-pointer transition">
                            <input type="checkbox" name="permissions[]" value="{{ $perm->id }}" class="create-perm-checkbox mt-0.5 rounded bg-white border-slate-300 text-blue-600">
                            <div>
                                <span class="block text-xs font-bold text-slate-800">{{ $perm->name }}</span>
                                <span class="block text-[10px] text-slate-500">{{ $perm->description }}</span>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            @if(isset($productPermissions) && $productPermissions->isNotEmpty())
            <div>
                <div class="flex items-center justify-between mb-2">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Product Access (Products &amp; Access)</label>
                    <button type="button" onclick="toggleAllPerms('create-prod-perm-checkbox')" class="text-[11px] font-bold text-emerald-600 hover:underline">Select / Clear All</button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 border border-emerald-200/80 rounded-2xl p-4 bg-emerald-50/40">
                    @foreach($productPermissions as $pPerm)
                        <label class="flex items-start space-x-2.5 p-2.5 rounded-xl bg-white border border-emerald-200/80 hover:border-emerald-400 cursor-pointer transition">
                            <input type="checkbox" name="permissions[]" value="{{ $pPerm->id }}" class="create-prod-perm-checkbox mt-0.5 rounded bg-white border-slate-300 text-emerald-600">
                            <div>
                                <span class="block text-xs font-bold text-slate-800">{{ $pPerm->name }}</span>
                                <span class="block text-[10px] text-slate-500">Allow view &amp; launch</span>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>
            @endif

            <div class="pt-4 flex items-center justify-end space-x-3">
                <button type="button" onclick="document.getElementById('wlCreateRoleModal').classList.add('hidden')" class="px-4 py-2 text-xs font-semibold text-slate-500 hover:text-slate-800">Cancel</button>
                <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold shadow-lg shadow-blue-600/25">Create Role</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Role Modal -->
<div id="wlEditRoleModal" class="fixed inset-0 z-[100] hidden bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 max-w-2xl w-full shadow-2xl overflow-y-auto max-h-[90vh]">
        <div class="flex items-center justify-between mb-5">
            <div>
                <h3 class="text-lg font-bold text-slate-900 font-heading">Edit Role Permissions</h3>
                <p class="text-xs text-slate-500">Update sidebar navigation access for this role.</p>
            </div>
            <button type="button" onclick="document.getElementById('wlEditRoleModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form id="wlEditRoleForm" action="" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Role Name</label>
                    <input type="text" id="wl_edit_role_name" name="name" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-900">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1">Description</label>
                    <input type="text" id="wl_edit_role_description" name="description" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs text-slate-900">
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between mb-2">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Sidebar Navigation Permissions</label>
                    <button type="button" onclick="toggleAllPerms('wl-edit-perm-checkbox')" class="text-[11px] font-bold text-blue-600 hover:underline">Select / Clear All</button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 max-h-60 overflow-y-auto border border-slate-200 rounded-2xl p-4 bg-slate-50">
                    @foreach($permissions as $perm)
                        <label class="flex items-start space-x-2.5 p-2.5 rounded-xl bg-white border border-slate-200/80 hover:border-blue-300 cursor-pointer transition">
                            <input type="checkbox" name="permissions[]" value="{{ $perm->id }}" class="wl-edit-perm-checkbox mt-0.5 rounded bg-white border-slate-300 text-blue-600" data-perm-id="{{ $perm->id }}">
                            <div>
                                <span class="block text-xs font-bold text-slate-800">{{ $perm->name }}</span>
                                <span class="block text-[10px] text-slate-500">{{ $perm->description }}</span>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>

            @if(isset($productPermissions) && $productPermissions->isNotEmpty())
            <div>
                <div class="flex items-center justify-between mb-2">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Product Access (Products &amp; Access)</label>
                    <button type="button" onclick="toggleAllPerms('wl-edit-prod-perm-checkbox')" class="text-[11px] font-bold text-emerald-600 hover:underline">Select / Clear All</button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 border border-emerald-200/80 rounded-2xl p-4 bg-emerald-50/40">
                    @foreach($productPermissions as $pPerm)
                        <label class="flex items-start space-x-2.5 p-2.5 rounded-xl bg-white border border-emerald-200/80 hover:border-emerald-400 cursor-pointer transition">
                            <input type="checkbox" name="permissions[]" value="{{ $pPerm->id }}" class="wl-edit-perm-checkbox wl-edit-prod-perm-checkbox mt-0.5 rounded bg-white border-slate-300 text-emerald-600" data-perm-id="{{ $pPerm->id }}">
                            <div>
                                <span class="block text-xs font-bold text-slate-800">{{ $pPerm->name }}</span>
                                <span class="block text-[10px] text-slate-500">Allow view &amp; launch</span>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>
            @endif

            <div class="pt-4 flex items-center justify-end space-x-3">
                <button type="button" onclick="document.getElementById('wlEditRoleModal').classList.add('hidden')" class="px-4 py-2 text-xs font-semibold text-slate-500 hover:text-slate-800">Cancel</button>
                <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold shadow-lg shadow-blue-600/25">Update Role</button>
            </div>
        </form>
    </div>
</div>
@endpush

@push('scripts')
<script>
    function switchWlTeamTab(tab) {
        const membersView = document.getElementById('wlMembersView');
        const rolesView = document.getElementById('wlRolesView');
        const membersTab = document.getElementById('wlMembersTab');
        const rolesTab = document.getElementById('wlRolesTab');

        if (tab === 'members') {
            membersView.classList.remove('hidden');
            rolesView.classList.add('hidden');
            membersTab.classList.add('border-blue-600', 'text-blue-600', 'font-bold');
            membersTab.classList.remove('border-transparent', 'text-slate-500', 'font-semibold');
            rolesTab.classList.remove('border-blue-600', 'text-blue-600', 'font-bold');
            rolesTab.classList.add('border-transparent', 'text-slate-500', 'font-semibold');
        } else {
            membersView.classList.add('hidden');
            rolesView.classList.remove('hidden');
            rolesTab.classList.add('border-blue-600', 'text-blue-600', 'font-bold');
            rolesTab.classList.remove('border-transparent', 'text-slate-500', 'font-semibold');
            membersTab.classList.remove('border-blue-600', 'text-blue-600', 'font-bold');
            membersTab.classList.add('border-transparent', 'text-slate-500', 'font-semibold');
        }
    }

    function openInviteMemberModal() {
        document.getElementById('wlCreateMemberModal').classList.remove('hidden');
        if (window.lucide) lucide.createIcons();
    }

    function openCreateRoleModal() {
        document.getElementById('wlCreateRoleModal').classList.remove('hidden');
        if (window.lucide) lucide.createIcons();
    }

    function openEditMemberModal(member) {
        document.getElementById('wlEditMemberForm').action = "{{ url('whitelabel/team') }}/" + member.id;
        document.getElementById('wl_em_name').value = member.name || '';
        document.getElementById('wl_em_designation').value = member.designation || '';
        document.getElementById('wl_em_status').value = member.status || 'active';
        if (member.role_id) {
            document.getElementById('wl_em_role_id').value = member.role_id;
        }
        document.getElementById('wlEditMemberModal').classList.remove('hidden');
        if (window.lucide) lucide.createIcons();
    }

    function openEditRoleModal(role) {
        document.getElementById('wlEditRoleForm').action = "{{ url('whitelabel/team/roles') }}/" + role.id;
        document.getElementById('wl_edit_role_name').value = role.name || '';
        document.getElementById('wl_edit_role_description').value = role.description || '';

        const permIds = (role.permission_ids || []).map(Number);
        document.querySelectorAll('.wl-edit-perm-checkbox').forEach(cb => {
            cb.checked = permIds.includes(Number(cb.getAttribute('data-perm-id')));
        });

        document.getElementById('wlEditRoleModal').classList.remove('hidden');
        if (window.lucide) lucide.createIcons();
    }

    function toggleAllPerms(cls) {
        const boxes = Array.from(document.querySelectorAll('.' + cls));
        const allChecked = boxes.length > 0 && boxes.every(b => b.checked);
        boxes.forEach(b => b.checked = !allChecked);
    }
</script>
@endpush
