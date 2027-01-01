<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SaveUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $account = $this->account();

        return $account
            ? $this->user()->can('update', $account)
            : $this->user()->can('create', User::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $account = $this->account();

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($account)],
            'password' => [$account ? 'nullable' : 'required', 'string', 'confirmed', Password::defaults()],
            'role' => [$this->managesAccess() ? 'required' : 'exclude', Rule::enum(UserRole::class)],
            'can_view_archive' => [$this->managesAccess() ? 'boolean' : 'exclude'],
        ];
    }

    /**
     * Write the validated values, touching role and archive access only when permitted.
     */
    public function saveTo(User $account): User
    {
        $account->fill($this->safe()->only(['name', 'email']));

        if ($this->filled('password')) {
            $account->password = $this->validated('password');
            $account->setRememberToken(Str::random(60));
        }

        if ($this->managesAccess()) {
            $account->role = $this->enum('role', UserRole::class);
            $account->can_view_archive = $this->boolean('can_view_archive');
        }

        $account->save();

        return $account;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(['email' => Str::lower(trim($this->email))]);
        }
    }

    private function account(): ?User
    {
        return $this->route('user');
    }

    private function managesAccess(): bool
    {
        $account = $this->account();

        return $account === null || $this->user()->can('manageAccess', $account);
    }
}
