<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Permission;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Mirrors the database defaults so unsaved users are never treated as admins.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'peneliti',
        'can_view_archive' => false,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'approved_at' => 'datetime',
            'can_view_archive' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isApproved(): bool
    {
        return $this->approved_at !== null;
    }

    public function hasPermission(Permission $permission): bool
    {
        if (! $this->isApproved()) {
            return false;
        }

        return $this->isAdmin()
            || in_array($permission->value, once(fn (): array => RolePermission::valuesFor($this->role)), true);
    }

    public function canViewArchive(): bool
    {
        return $this->isApproved() && ($this->isAdmin() || $this->can_view_archive);
    }

    public function approve(User $approver): void
    {
        $this->forceFill(['approved_at' => now(), 'approved_by' => $approver->id])->save();
    }

    public function revokeApproval(): void
    {
        $this->forceFill(['approved_at' => null, 'approved_by' => null])->save();
    }

    /**
     * @param  Builder<User>  $query
     */
    public function scopePendingApproval(Builder $query): void
    {
        $query->whereNull('approved_at');
    }
}
