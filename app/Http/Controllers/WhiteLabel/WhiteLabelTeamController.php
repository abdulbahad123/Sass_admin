<?php

namespace App\Http\Controllers\WhiteLabel;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class WhiteLabelTeamController extends Controller
{
    public static function sidebarPermissionsDefinition(): array
    {
        return [
            ['slug' => 'wl-dashboard',        'name' => 'Dashboard',             'description' => 'Access agency overview dashboard & analytics'],
            ['slug' => 'wl-clients',          'name' => 'Clients',               'description' => 'View and onboard agency clients'],
            ['slug' => 'wl-products',         'name' => 'Products & Access',     'description' => 'View and launch authorized SaaS products'],
            ['slug' => 'wl-subscriptions',    'name' => 'My Subscription',       'description' => 'View white-label subscription & validity'],
            ['slug' => 'wl-team',             'name' => 'Team Members',          'description' => 'Manage team members, roles & permissions'],
            ['slug' => 'wl-activity-logs',    'name' => 'Activity Logs',         'description' => 'View agency audit & activity logs'],
            ['slug' => 'wl-tickets',          'name' => 'Support Tickets',       'description' => 'View, create and reply to support tickets'],
            ['slug' => 'wl-website',          'name' => 'Website Management',    'description' => 'Manage landing page, testimonials, FAQ, contact, policies & pricing'],
            ['slug' => 'wl-branding',         'name' => 'Branding & Settings',   'description' => 'Manage agency branding, logos & colors'],
            ['slug' => 'wl-ai-settings',      'name' => 'AI Engine & API Keys',  'description' => 'Configure Gemini & OpenAI API keys'],
            ['slug' => 'wl-whatsapp-gateway', 'name' => 'WhatsApp Gateway',      'description' => 'Configure WhatsApp gateway & test messages'],
        ];
    }

    protected function ensureWhiteLabelSetup(?Agency $agency = null): void
    {
        try {
            Schema::table('roles', function ($table) {
                $table->dropUnique('roles_name_unique');
            });
        } catch (\Throwable $e) {
            // Already dropped or absent
        }

        foreach (self::sidebarPermissionsDefinition() as $perm) {
            Permission::firstOrCreate(
                ['slug' => $perm['slug']],
                [
                    'name'        => $perm['name'],
                    'description' => $perm['description'],
                    'category'    => 'whitelabel',
                ]
            );
        }

        $agencyProducts = $agency ? $agency->enabled_products : Product::where('is_active', true)->get();
        foreach ($agencyProducts as $prod) {
            Permission::firstOrCreate(
                ['slug' => 'wl-product-' . $prod->id],
                [
                    'name'        => $prod->name,
                    'description' => "View & launch {$prod->name} in Products & Access",
                    'category'    => 'whitelabel_product',
                ]
            );
        }
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $agency = Agency::resolveCurrent($request, $user);

        if (!$agency) {
            return redirect()->route('whitelabel.dashboard')->with('error', 'Agency profile not found.');
        }

        $this->ensureWhiteLabelSetup($agency);

        $members = User::where('agency_id', $agency->id)
            ->whereIn('role', ['team_member', 'white_label_agency'])
            ->with('roles')
            ->latest()
            ->get();

        $roles = Role::where('agency_id', $agency->id)
            ->with('permissions')
            ->withCount('users')
            ->latest()
            ->get();

        $slugOrder = array_column(self::sidebarPermissionsDefinition(), 'slug');
        $permissions = Permission::where('category', 'whitelabel')
            ->get()
            ->sortBy(fn ($p) => array_search($p->slug, $slugOrder, true))
            ->values();

        $enabledProductSlugs = $agency->enabled_products->map(fn ($p) => 'wl-product-' . $p->id)->toArray();
        $productPermissions = Permission::where('category', 'whitelabel_product')
            ->whereIn('slug', $enabledProductSlugs)
            ->orderBy('id')
            ->get();

        return view('whitelabel.team.index', compact('user', 'agency', 'members', 'roles', 'permissions', 'productPermissions'));
    }

    public function store(Request $request)
    {
        $authUser = Auth::user();
        $agency = Agency::resolveCurrent($request, $authUser);
        if (!$agency) {
            return back()->with('error', 'Agency profile not found.');
        }

        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'email'       => 'required|email|unique:users,email',
            'password'    => 'required|string|min:6',
            'designation' => 'nullable|string|max:100',
            'role_id'     => 'required|exists:roles,id',
        ]);

        $role = Role::where('id', $validated['role_id'])
            ->where('agency_id', $agency->id)
            ->firstOrFail();

        $member = User::create([
            'name'        => $validated['name'],
            'email'       => $validated['email'],
            'password'    => Hash::make($validated['password']),
            'role'        => 'team_member',
            'designation' => $validated['designation'] ?? $role->name,
            'agency_id'   => $agency->id,
            'status'      => 'active',
        ]);

        $member->roles()->attach($role->id);

        AuditLog::create([
            'user_id'    => $authUser->id,
            'user_name'  => $authUser->name,
            'action'     => "Invited White-Label Team Member '{$member->name}' with role '{$role->name}'",
            'ip_address' => $request->ip(),
        ]);

        return redirect()->route('whitelabel.team.index')->with('success', "Team member '{$member->name}' added with role '{$role->name}'!");
    }

    public function update(Request $request, User $member)
    {
        $authUser = Auth::user();
        $agency = Agency::resolveCurrent($request, $authUser);
        if (!$agency || (int) $member->agency_id !== (int) $agency->id || $member->role !== 'team_member') {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'designation' => 'nullable|string|max:100',
            'role_id'     => 'required|exists:roles,id',
            'status'      => 'required|in:active,suspended',
            'password'    => 'nullable|string|min:6',
        ]);

        $role = Role::where('id', $validated['role_id'])
            ->where('agency_id', $agency->id)
            ->firstOrFail();

        $updateData = [
            'name'        => $validated['name'],
            'designation' => $validated['designation'] ?? $role->name,
            'status'      => $validated['status'],
        ];
        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $member->update($updateData);
        $member->roles()->sync([$role->id]);

        AuditLog::create([
            'user_id'    => $authUser->id,
            'user_name'  => $authUser->name,
            'action'     => "Updated Team Member '{$member->name}' (Role: {$role->name}, Status: {$validated['status']})",
            'ip_address' => $request->ip(),
        ]);

        return redirect()->route('whitelabel.team.index')->with('success', "Team member '{$member->name}' updated successfully!");
    }

    public function destroy(Request $request, User $member)
    {
        $authUser = Auth::user();
        $agency = Agency::resolveCurrent($request, $authUser);
        if (!$agency || (int) $member->agency_id !== (int) $agency->id || $member->role !== 'team_member' || $member->id === $authUser->id) {
            abort(403, 'Unauthorized action.');
        }

        $name = $member->name;
        $member->roles()->detach();
        $member->delete();

        AuditLog::create([
            'user_id'    => $authUser->id,
            'user_name'  => $authUser->name,
            'action'     => "Removed White-Label Team Member '{$name}'",
            'ip_address' => $request->ip(),
        ]);

        return redirect()->route('whitelabel.team.index')->with('success', "Team member '{$name}' removed.");
    }

    public function storeRole(Request $request)
    {
        $authUser = Auth::user();
        $agency = Agency::resolveCurrent($request, $authUser);
        if (!$agency) {
            return back()->with('error', 'Agency profile not found.');
        }

        $this->ensureWhiteLabelSetup($agency);

        $validated = $request->validate([
            'name'          => 'required|string|max:100',
            'description'   => 'nullable|string|max:255',
            'permissions'   => 'required|array|min:1',
            'permissions.*' => 'exists:permissions,id',
        ]);

        $exists = Role::where('agency_id', $agency->id)
            ->whereRaw('LOWER(name) = ?', [strtolower(trim($validated['name']))])
            ->exists();
        if ($exists) {
            return back()->with('error', "A role named '{$validated['name']}' already exists in your agency.");
        }

        $allowedPermIds = Permission::whereIn('category', ['whitelabel', 'whitelabel_product'])
            ->whereIn('id', $validated['permissions'])
            ->pluck('id')
            ->toArray();

        $role = Role::create([
            'name'        => trim($validated['name']),
            'slug'        => Str::slug($validated['name']) . '-wl-' . $agency->id . '-' . Str::lower(Str::random(4)),
            'description' => $validated['description'] ?? null,
            'agency_id'   => $agency->id,
            'is_system'   => false,
        ]);

        $role->permissions()->sync($allowedPermIds);

        AuditLog::create([
            'user_id'    => $authUser->id,
            'user_name'  => $authUser->name,
            'action'     => "Created White-Label Role '{$role->name}' (" . count($allowedPermIds) . " permissions)",
            'ip_address' => $request->ip(),
        ]);

        return redirect()->route('whitelabel.team.index')->with('success', "Role '{$role->name}' created successfully!");
    }

    public function updateRole(Request $request, Role $role)
    {
        $authUser = Auth::user();
        $agency = Agency::resolveCurrent($request, $authUser);
        if (!$agency || (int) $role->agency_id !== (int) $agency->id || $role->is_system) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'name'          => 'required|string|max:100',
            'description'   => 'nullable|string|max:255',
            'permissions'   => 'required|array|min:1',
            'permissions.*' => 'exists:permissions,id',
        ]);

        $allowedPermIds = Permission::whereIn('category', ['whitelabel', 'whitelabel_product'])
            ->whereIn('id', $validated['permissions'])
            ->pluck('id')
            ->toArray();

        $role->update([
            'name'        => trim($validated['name']),
            'description' => $validated['description'] ?? null,
        ]);

        $role->permissions()->sync($allowedPermIds);

        AuditLog::create([
            'user_id'    => $authUser->id,
            'user_name'  => $authUser->name,
            'action'     => "Updated White-Label Role '{$role->name}' (" . count($allowedPermIds) . " permissions)",
            'ip_address' => $request->ip(),
        ]);

        return redirect()->route('whitelabel.team.index')->with('success', "Role '{$role->name}' updated successfully!");
    }

    public function destroyRole(Request $request, Role $role)
    {
        $authUser = Auth::user();
        $agency = Agency::resolveCurrent($request, $authUser);
        if (!$agency || (int) $role->agency_id !== (int) $agency->id || $role->is_system) {
            abort(403, 'Unauthorized action.');
        }

        $name = $role->name;
        $role->users()->detach();
        $role->permissions()->detach();
        $role->delete();

        AuditLog::create([
            'user_id'    => $authUser->id,
            'user_name'  => $authUser->name,
            'action'     => "Deleted White-Label Role '{$name}'",
            'ip_address' => $request->ip(),
        ]);

        return redirect()->route('whitelabel.team.index')->with('success', "Role '{$name}' deleted.");
    }
}
