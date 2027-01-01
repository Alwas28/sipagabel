<?php

namespace App\Models;

use App\Enums\Permission;
use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

#[Fillable(['name'])]
class Role extends Model
{
    /** @use HasFactory<RoleFactory> */
    use HasFactory;

    /**
     * The built-in role that always has every permission.
     */
    public static function admin(): self
    {
        return self::query()->where('is_admin', true)->sole();
    }

    /**
     * The role given to people who register themselves.
     */
    public static function default(): self
    {
        return self::query()->where('is_default', true)->sole();
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return HasMany<RolePermission, $this>
     */
    public function permissions(): HasMany
    {
        return $this->hasMany(RolePermission::class);
    }

    public function grants(Permission $permission): bool
    {
        return $this->is_admin
            || $this->permissions->contains(fn (RolePermission $granted): bool => $granted->permission === $permission);
    }

    /**
     * Save the name and replace every permission of this role.
     *
     * @param  array<int, string>  $permissions
     */
    public function saveWithPermissions(string $name, array $permissions): void
    {
        DB::transaction(function () use ($name, $permissions): void {
            $this->fill(['name' => $name])->save();
            $this->permissions()->whereNotIn('permission', $permissions)->delete();

            foreach ($permissions as $permission) {
                $this->permissions()->firstOrCreate(['permission' => $permission]);
            }
        });

        $this->unsetRelation('permissions');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_admin' => 'boolean', 'is_default' => 'boolean'];
    }
}
