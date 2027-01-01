<?php

namespace App\Models;

use App\Enums\Permission;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['permission'])]
class RolePermission extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['permission' => Permission::class];
    }
}
