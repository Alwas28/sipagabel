<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Turn the two fixed roles into editable records, keeping existing users and permissions.
     */
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->boolean('is_admin')->default(false);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        $timestamps = ['created_at' => now(), 'updated_at' => now()];
        $roleIds = [
            'admin' => DB::table('roles')->insertGetId(['name' => 'Admin', 'is_admin' => true, 'is_default' => false, ...$timestamps]),
            'peneliti' => DB::table('roles')->insertGetId(['name' => 'Peneliti', 'is_admin' => false, 'is_default' => true, ...$timestamps]),
        ];

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->constrained()->restrictOnDelete();
        });

        foreach ($roleIds as $role => $roleId) {
            DB::table('users')->where('role', $role)->update(['role_id' => $roleId]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id')->nullable(false)->change();
            $table->dropColumn('role');
        });

        $permissions = DB::table('role_permissions')->where('role', 'peneliti')->pluck('permission');
        Schema::drop('role_permissions');

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->string('permission', 50);
            $table->timestamps();
            $table->unique(['role_id', 'permission']);
        });

        DB::table('role_permissions')->insert($permissions->map(
            fn (string $permission): array => ['role_id' => $roleIds['peneliti'], 'permission' => $permission, ...$timestamps],
        )->all());
    }

    /**
     * Custom roles cannot be expressed in the old structure: their users become plain
     * researchers and their permissions are lost.
     */
    public function down(): void
    {
        $permissions = DB::table('role_permissions')
            ->join('roles', 'roles.id', '=', 'role_permissions.role_id')
            ->where('roles.is_default', true)
            ->pluck('permission');

        Schema::drop('role_permissions');

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('peneliti');
        });

        DB::table('users')
            ->whereIn('role_id', DB::table('roles')->where('is_admin', true)->pluck('id'))
            ->update(['role' => 'admin']);

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['role_id']);
            $table->dropColumn('role_id');
        });

        Schema::drop('roles');

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->id();
            $table->string('role', 20);
            $table->string('permission', 50);
            $table->timestamps();
            $table->unique(['role', 'permission']);
        });

        DB::table('role_permissions')->insert($permissions->map(
            fn (string $permission): array => ['role' => 'peneliti', 'permission' => $permission, 'created_at' => now(), 'updated_at' => now()],
        )->all());
    }
};
