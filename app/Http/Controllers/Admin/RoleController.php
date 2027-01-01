<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveRoleRequest;
use App\Models\AuditLog;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Role::class);

        return view('admin.roles.index', [
            'roles' => Role::query()
                ->with('permissions')
                ->withCount('users')
                ->orderByDesc('is_admin')
                ->orderByDesc('is_default')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Role::class);

        return $this->form(new Role);
    }

    public function store(SaveRoleRequest $request): RedirectResponse
    {
        $role = $request->saveTo(new Role);
        AuditLog::record('role.saved', ['tindakan' => 'dibuat', 'role' => $role->name]);

        return redirect()->route('admin.roles.index')->with('status', "Role {$role->name} berhasil dibuat.");
    }

    public function edit(Role $role): View
    {
        Gate::authorize('update', $role);

        return $this->form($role);
    }

    public function update(SaveRoleRequest $request, Role $role): RedirectResponse
    {
        $request->saveTo($role);
        AuditLog::record('role.saved', ['tindakan' => 'diubah', 'role' => $role->name]);

        return redirect()->route('admin.roles.index')->with('status', "Role {$role->name} berhasil diperbarui.");
    }

    public function destroy(Role $role): RedirectResponse
    {
        Gate::authorize('delete', $role);

        $role->delete();
        AuditLog::record('role.saved', ['tindakan' => 'dihapus', 'role' => $role->name]);

        return redirect()->route('admin.roles.index')->with('status', "Role {$role->name} dihapus.");
    }

    private function form(Role $role): View
    {
        return view('admin.roles.form', [
            'role' => $role,
            'permissions' => Permission::cases(),
            'granted' => $role->permissions->map(fn ($granted): string => $granted->permission->value)->all(),
        ]);
    }
}
