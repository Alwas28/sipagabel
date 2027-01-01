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
        Schema::create('response_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->foreignId('questionnaire_id')->constrained()->cascadeOnDelete();
            $table->foreignId('questionnaire_group_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('instrument_version_id')->constrained()->restrictOnDelete();
            $table->foreignId('decision_config_id')->constrained()->restrictOnDelete();
            $table->string('build_id', 60);
            $table->string('cohort', 10);
            $table->boolean('is_test')->default(false);
            $table->string('consent_status', 10);
            $table->string('submission_token', 64)->unique();
            $table->string('result_token', 64)->unique();
            $table->string('active_key', 120)->nullable()->unique()->comment('One live submission per student number and questionnaire');
            $table->json('draft_answers')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('superseded_at')->nullable();
            $table->foreignId('superseded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['questionnaire_id', 'submitted_at']);
        });

        Schema::create('participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('response_session_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('student_number', 30);
            $table->unsignedTinyInteger('age');
            $table->string('email')->nullable();
            $table->timestamps();
        });

        Schema::create('responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('response_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('value');
            $table->timestamps();
            $table->unique(['response_session_id', 'item_id']);
        });

        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('response_session_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('score_v');
            $table->unsignedTinyInteger('score_a');
            $table->unsignedTinyInteger('score_k');
            $table->string('terminal_rule', 5)->index();
            $table->string('highlighted', 3)->default('');
            $table->boolean('uniform_flag');
            $table->json('trace');
            $table->timestamp('computed_at');
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor_role', 50)->nullable();
            $table->string('event', 50)->index();
            $table->foreignId('questionnaire_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('response_session_id')->nullable()->constrained()->nullOnDelete();
            $table->json('details')->nullable();
            $table->timestamp('created_at')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('profiles');
        Schema::dropIfExists('responses');
        Schema::dropIfExists('participants');
        Schema::dropIfExists('response_sessions');
    }
};
