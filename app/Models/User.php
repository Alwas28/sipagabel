<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Permission;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Mirrors the database default for accounts that are not saved yet.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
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
            'approved_at' => 'datetime',
            'can_view_archive' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Questionnaires owned by this user.
     *
     * @return HasMany<Questionnaire, $this>
     */
    public function questionnaires(): HasMany
    {
        return $this->hasMany(Questionnaire::class, 'owner_id');
    }

    public function isAdmin(): bool
    {
        return $this->role?->is_admin === true;
    }

    public function isApproved(): bool
    {
        return $this->approved_at !== null;
    }

    public function hasPermission(Permission $permission): bool
    {
        return $this->isApproved() && $this->role?->grants($permission) === true;
    }

    public function canViewArchive(): bool
    {
        return $this->hasPermission(Permission::ViewArchive) || ($this->isApproved() && $this->can_view_archive);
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
