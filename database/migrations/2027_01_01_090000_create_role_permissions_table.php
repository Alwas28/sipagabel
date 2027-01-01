<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('role_permissions', function (Blueprint $table) {
            $table->id();
            $table->string('role', 20);
            $table->string('permission', 50);
            $table->timestamps();
            $table->unique(['role', 'permission']);
        });

        DB::table('role_permissions')->insert(array_map(
            fn (string $permission): array => [
                'role' => 'peneliti',
                'permission' => $permission,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            ['manage-questionnaires', 'view-respondents', 'manage-institutions', 'export-data'],
        ));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('role_permissions');
    }
};
