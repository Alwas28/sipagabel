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
        Schema::create('instrument_versions', function (Blueprint $table) {
            $table->id();
            $table->string('version', 30)->unique();
            $table->string('status', 20)->default('draft');
            $table->string('checksum', 64)->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamp('main_opened_at')->nullable();
            $table->timestamps();
        });

        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instrument_version_id')->constrained()->cascadeOnDelete();
            $table->string('item_key', 5);
            $table->string('code', 5);
            $table->char('modality', 1);
            $table->string('rule_key', 5);
            $table->string('text', 500);
            $table->unsignedTinyInteger('sort_order');
            $table->timestamps();
            $table->unique(['instrument_version_id', 'item_key']);
            $table->unique(['instrument_version_id', 'code']);
        });

        Schema::create('decision_configs', function (Blueprint $table) {
            $table->id();
            $table->string('config_key', 60)->unique();
            $table->string('rules_version', 30);
            $table->unsignedTinyInteger('threshold');
            $table->unsignedTinyInteger('tolerance');
            $table->string('status', 20)->default('draft');
            $table->string('note')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        $this->insertReleaseCandidate();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('decision_configs');
        Schema::dropIfExists('items');
        Schema::dropIfExists('instrument_versions');
    }

    /**
     * Version 2.0-RC1 is usable for trials and pilots; main data stays locked until an admin opens it.
     */
    private function insertReleaseCandidate(): void
    {
        $timestamps = ['created_at' => now(), 'updated_at' => now()];
        $items = require database_path('data/instrument-2.0-rc1.php');

        $versionId = DB::table('instrument_versions')->insertGetId([
            'version' => '2.0-RC1',
            'status' => 'active',
            'checksum' => hash('sha256', json_encode(
                array_map(fn (array $item): array => [$item['item_key'], $item['code'], $item['text']], $items),
                JSON_UNESCAPED_UNICODE,
            )),
            'released_at' => now(),
            ...$timestamps,
        ]);

        DB::table('items')->insert(array_map(fn (array $item, int $index): array => [
            ...$item,
            'instrument_version_id' => $versionId,
            'modality' => $item['code'][0],
            'rule_key' => sprintf('R%02d', $index + 1),
            'sort_order' => $index + 1,
            ...$timestamps,
        ], $items, array_keys($items)));

        DB::table('decision_configs')->insert([
            'config_key' => '2.0-RC1/T15/D3',
            'rules_version' => '2.0-RC1',
            'threshold' => 15,
            'tolerance' => 3,
            'status' => 'active',
            'note' => 'Parameter awal dari SRS',
            ...$timestamps,
        ]);
    }
};
