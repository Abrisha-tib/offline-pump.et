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

        if (! Schema::hasTable('customers')) {
            return;
        }

        DB::statement('ALTER TABLE `customers` MODIFY `phone` TEXT NULL');
        DB::statement('ALTER TABLE `customers` MODIFY `email` TEXT NULL');
        DB::statement('ALTER TABLE `customers` MODIFY `kebele` TEXT NULL');
        DB::statement('ALTER TABLE `customers` MODIFY `address` TEXT NULL');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        if (! Schema::hasTable('customers')) {
            return;
        }

        DB::statement('ALTER TABLE `customers` MODIFY `phone` VARCHAR(255) NULL');
        DB::statement('ALTER TABLE `customers` MODIFY `email` VARCHAR(255) NULL');
        DB::statement('ALTER TABLE `customers` MODIFY `kebele` VARCHAR(255) NULL');
        DB::statement('ALTER TABLE `customers` MODIFY `address` VARCHAR(255) NULL');
    }
};
