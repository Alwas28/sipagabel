<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\RolePermission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RolePermissionController extends Controller
{
    public function edit(): View
    {
        return view('admin.roles.edit', [
            'permissions' => Permission::cases(),
            'granted' => RolePermission::valuesFor(UserRole::Researcher),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'permissions' => ['array'],
            'permissions.*' => ['string', 'distinct', Rule::enum(Permission::class)],
        ]);

        RolePermission::sync(UserRole::Researcher, $validated['permissions'] ?? []);

        return back()->with('status', 'Hak akses Peneliti berhasil disimpan.');
    }
}
