<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveUserRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $onlyPending = $request->query('status') === 'menunggu';

        return view('admin.users.index', [
            'users' => User::query()
                ->with('role')
                ->when($onlyPending, fn ($query) => $query->pendingApproval())
                ->orderByRaw('approved_at is not null')
                ->orderBy('name')
                ->orderBy('id')
                ->paginate(20)
                ->withQueryString(),
            'onlyPending' => $onlyPending,
            'pendingUserCount' => User::query()->pendingApproval()->count(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('admin.users.form', ['account' => new User, 'roles' => $this->roleOptions()]);
    }

    public function store(SaveUserRequest $request): RedirectResponse
    {
        $account = $request->saveTo(new User);
        $account->approve($request->user());

        return redirect()->route('admin.users.index')->with('status', "Akun {$account->name} berhasil dibuat.");
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('admin.users.form', ['account' => $user, 'roles' => $this->roleOptions()]);
    }

    public function update(SaveUserRequest $request, User $user): RedirectResponse
    {
        $request->saveTo($user);

        return redirect()->route('admin.users.index')->with('status', "Akun {$user->name} berhasil diperbarui.");
    }

    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $user->delete();

        return redirect()->route('admin.users.index')->with('status', "Akun {$user->name} dihapus.");
    }

    /**
     * @return Collection<int, Role>
     */
    private function roleOptions(): Collection
    {
        return Role::query()->orderBy('name')->get();
    }
}
