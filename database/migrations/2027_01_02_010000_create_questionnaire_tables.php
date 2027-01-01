<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('institutions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('type', 20);
            $table->string('city', 100)->default('');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['name', 'city']);
        });

        Schema::create('questionnaires', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->foreignId('institution_id')->constrained()->restrictOnDelete();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->string('audience', 20);
            $table->string('cohort', 10);
            $table->string('status', 20)->default('draft')->index();
            $table->string('permission_note', 500)->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->foreignId('instrument_version_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('decision_config_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('questionnaire_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('questionnaire_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->timestamps();
            $table->unique(['questionnaire_id', 'name']);
        });

        Schema::create('questionnaire_user', function (Blueprint $table) {
            $table->foreignId('questionnaire_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['questionnaire_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('questionnaire_user');
        Schema::dropIfExists('questionnaire_groups');
        Schema::dropIfExists('questionnaires');
        Schema::dropIfExists('institutions');
    }
};
