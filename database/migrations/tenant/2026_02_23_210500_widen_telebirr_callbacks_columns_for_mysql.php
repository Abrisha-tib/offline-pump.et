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

        if (! Schema::hasTable('telebirr_callbacks')) {
            return;
        }

        // payload and signature are stored encrypted in the model; encrypted values are not valid JSON.
        DB::statement('ALTER TABLE `telebirr_callbacks` MODIFY `payload` LONGTEXT NOT NULL');
        DB::statement('ALTER TABLE `telebirr_callbacks` MODIFY `signature` TEXT NULL');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        if (! Schema::hasTable('telebirr_callbacks')) {
            return;
        }

        DB::statement('ALTER TABLE `telebirr_callbacks` MODIFY `payload` JSON NOT NULL');
        DB::statement('ALTER TABLE `telebirr_callbacks` MODIFY `signature` VARCHAR(255) NULL');
    }
};
