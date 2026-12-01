<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\RolePermission;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Administrator only: user accounts, roles, activation and role permissions. */
class AccessControlController extends Controller
{
    public function index(Request $request)
    {
        $role = $request->query('role');
        $search = trim((string) $request->query('q'));

        $users = User::query()
            ->when(array_key_exists((string) $role, Permissions::ROLES), fn ($q) => $q->where('role', $role))
            ->when($role === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('username', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->orderByRaw("case role when 'admin' then 0 when 'custodian' then 1 else 2 end")
            ->orderBy('name')
            ->paginate(\App\Support\PerPage::from($request))->withQueryString();

        Permissions::seedDefaults();
        $matrix = RolePermission::all()->groupBy('role')->map->keyBy('module');

        return view('access.index', compact('users', 'role', 'search', 'matrix'));
    }

    public function storeUser(Request $request)
    {
        $data = $request->validateWithBag('user', $this->userRules());
        if ($data['role'] !== 'reporter') {
            $data['reporter_type'] = null;
        }
        // The temporary password must be replaced at the first sign-in.
        $user = User::create($data + ['must_change_password' => true]);

        return back()->with('success', "Account for {$user->name} was created. They will be asked to choose their own password at the first sign-in.");
    }

    public function updateUser(Request $request, User $user)
    {
        $data = $request->validateWithBag('user', $this->userRules($user));

        if ($user->is($request->user())) {
            // Prevent the administrator from locking themselves out.
            $data['role'] = 'admin';
            $data['is_active'] = true;
        }
        if ($data['role'] !== 'reporter') {
            $data['reporter_type'] = null;
        }
        $reset = ! empty($data['password']);
        if (! $reset) {
            unset($data['password']);
        } elseif (! $user->is($request->user())) {
            // A password set by the administrator is temporary.
            $data['must_change_password'] = true;
        }

        $user->update($data);

        return back()->with('success', "Account for {$user->name} was updated.".($reset && ! $user->is($request->user()) ? ' The new password is temporary; they will choose their own at the next sign-in.' : ''));
    }

    public function toggleUser(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', "{$user->name} is now ".($user->is_active ? 'active' : 'inactive').'.');
    }

    public function updatePermissions(Request $request)
    {
        $input = $request->input('perm', []);
        $before = RolePermission::all()->mapWithKeys(fn ($p) => [$p->role.'.'.$p->module => $p->only(['can_view', 'can_create', 'can_edit', 'can_delete'])]);
        $changes = [];

        foreach (['custodian', 'reporter'] as $role) {
            foreach (array_keys(Permissions::MODULES) as $module) {
                $values = [];
                foreach (Permissions::ACTIONS as $action) {
                    $values['can_'.$action] = ! empty($input[$role][$module][$action]);
                }
                // Any action implies view access.
                if ($values['can_create'] || $values['can_edit'] || $values['can_delete']) {
                    $values['can_view'] = true;
                }
                // Everyone lands on the dashboard after login, so it is always viewable.
                if ($module === 'dashboard') {
                    $values['can_view'] = true;
                }
                RolePermission::updateOrCreate(['role' => $role, 'module' => $module], $values);
                foreach ($values as $k => $v) {
                    $old = (bool) ($before[$role.'.'.$module][$k] ?? false);
                    if ($old !== $v) {
                        $changes[Permissions::ROLES[$role].' · '.Permissions::MODULES[$module].' · '.str_replace('can_', '', $k)] = [$old ? 'Yes' : 'No', $v ? 'Yes' : 'No'];
                    }
                }
            }
        }
        if ($changes) {
            ActivityLog::record('updated', 'Role permissions changed ('.count($changes).' setting(s))', 'RolePermission', ['changes' => $changes]);
        }

        return back()->with('success', 'Role permissions were saved.');
    }

    public function resetPermissions()
    {
        Permissions::seedDefaults(overwrite: true);
        ActivityLog::record('updated', 'Role permissions reset to the defaults', 'RolePermission');

        return back()->with('success', 'Role permissions were reset to the defaults.');
    }

    private function userRules(?User $user = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($user?->id)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user?->id)],
            'role' => ['required', Rule::in(array_keys(Permissions::ROLES))],
            'reporter_type' => ['nullable', 'required_if:role,reporter', Rule::in(['student', 'teacher'])],
            'is_active' => ['required', 'boolean'],
            'password' => [$user ? 'nullable' : 'required', Password::min(8)],
        ];
    }
}
