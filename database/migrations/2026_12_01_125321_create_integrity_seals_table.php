<?php

use App\Support\Integrity\IntegrityChain;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The tamper-evident chain: one append-only seal per report submission,
 * evidence file and case activity. Each seal's hash covers the previous
 * seal's hash, so changing or deleting any sealed record, or any seal,
 * breaks every link after it. Records that already exist are sealed in
 * the order they were created.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('integrity_seals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sequence')->unique();
            $table->string('record_type', 20);
            $table->unsignedBigInteger('record_id');

            // Not a foreign key: a seal must outlive its record, so a deleted record shows up as missing.
            $table->unsignedBigInteger('report_id')->nullable()->index();
            $table->char('content_hash', 64);
            $table->char('previous_hash', 64);
            $table->char('hash', 64)->unique();
            $table->timestamp('sealed_at');

            $table->unique(['record_type', 'record_id']);
        });

        // A single row naming the latest seal. Locking it makes appending to the chain one-at-a-time.
        Schema::create('integrity_chain_head', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->unsignedBigInteger('sequence');
            $table->char('hash', 64);
            $table->timestamp('updated_at')->nullable();
        });

        DB::table('integrity_chain_head')->insert([
            'id' => 1,
            'sequence' => 0,
            'hash' => IntegrityChain::GENESIS_HASH,
            'updated_at' => now(),
        ]);

        app(IntegrityChain::class)->sealExistingRecords();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('integrity_chain_head');
        Schema::dropIfExists('integrity_seals');
    }
};
