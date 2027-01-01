<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Version 1.0 data keeps its original ids and is never mixed with version 2.0 tables.
     */
    public function up(): void
    {
        Schema::create('legacy_questionnaires', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('legacy_responses', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->foreignId('legacy_questionnaire_id')->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->string('student_number', 20);
            $table->string('email', 100);
            $table->integer('age');
            $table->char('answers', 19);
            $table->string('category', 20)->index();
            $table->boolean('is_tie');
            $table->unsignedSmallInteger('fill_order');
            $table->timestamp('submitted_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('legacy_responses');
        Schema::dropIfExists('legacy_questionnaires');
    }
};
