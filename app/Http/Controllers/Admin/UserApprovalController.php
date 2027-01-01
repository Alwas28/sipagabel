<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class UserApprovalController extends Controller
{
    public function store(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manageAccess', $user);

        $user->approve($request->user());

        return back()->with('status', "Akun {$user->name} sudah diverifikasi.");
    }

    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('manageAccess', $user);

        $user->revokeApproval();

        return back()->with('status', "Akses akun {$user->name} dicabut.");
    }
}
