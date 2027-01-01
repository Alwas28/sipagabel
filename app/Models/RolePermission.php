<?php

namespace App\Models;

use App\Enums\Permission;
use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

#[Fillable(['role', 'permission'])]
class RolePermission extends Model
{
    /**
     * @return array<int, string>
     */
    public static function valuesFor(UserRole $role): array
    {
        return self::query()->where('role', $role)->toBase()->pluck('permission')->all();
    }

    /**
     * Replace every permission granted to a role.
     *
     * @param  array<int, string>  $permissions
     */
    public static function sync(UserRole $role, array $permissions): void
    {
        DB::transaction(function () use ($role, $permissions): void {
            self::query()->where('role', $role)->whereNotIn('permission', $permissions)->delete();

            foreach ($permissions as $permission) {
                self::query()->firstOrCreate(['role' => $role, 'permission' => $permission]);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'permission' => Permission::class,
        ];
    }
}
