<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $managesUsers = $request->user()->can('viewAny', User::class);

        return view('dashboard', [
            'pendingUserCount' => $managesUsers ? User::query()->pendingApproval()->count() : null,
        ]);
    }
}
