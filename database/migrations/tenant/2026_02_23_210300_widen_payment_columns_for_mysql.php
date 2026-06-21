<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        if (! Schema::hasTable('payments')) {
            return;
        }

        // raw_payload is stored encrypted in the model; encrypted values are not JSON.
        // Use LONGTEXT to avoid truncation and type mismatch.
        DB::statement('ALTER TABLE `payments` MODIFY `raw_payload` LONGTEXT NULL');

        // Identifier fields are indexed/unique; keep them as VARCHAR.
        DB::statement('ALTER TABLE `payments` MODIFY `telebirr_txn_id` VARCHAR(255) NULL');
        DB::statement('ALTER TABLE `payments` MODIFY `receipt_number` VARCHAR(255) NULL');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        if (! Schema::hasTable('payments')) {
            return;
        }

        DB::statement('ALTER TABLE `payments` MODIFY `raw_payload` JSON NULL');
        DB::statement('ALTER TABLE `payments` MODIFY `telebirr_txn_id` VARCHAR(255) NULL');
        DB::statement('ALTER TABLE `payments` MODIFY `receipt_number` VARCHAR(255) NULL');
    }
};
