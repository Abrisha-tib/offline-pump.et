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
        Schema::table('telebirr_callbacks', function (Blueprint $table) {
            // Store raw payload immediately upon receipt (before validation)
            $table->text('raw_payload')->nullable()->after('payload');

            // Store request headers for debugging
            $table->json('headers')->nullable()->after('raw_payload');

            // Processing status for async workflow: received -> processing -> completed/failed
            $table->enum('processing_status', ['received', 'processing', 'completed', 'failed'])
                ->default('received')
                ->after('status');

            // Store error messages when validation/processing fails
            $table->text('error_message')->nullable()->after('processing_status');

            // Make telebirr_txn_id nullable so we can store callbacks even before extracting it
            // This allows debugging of malformed payloads
            $table->string('telebirr_txn_id', 255)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('telebirr_callbacks', function (Blueprint $table) {
            $table->dropColumn(['raw_payload', 'headers', 'processing_status', 'error_message']);
            $table->string('telebirr_txn_id', 255)->nullable(false)->change();
        });
    }
};
