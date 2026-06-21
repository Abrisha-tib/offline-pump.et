<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // encrypted:array stores ciphertext (string), not valid JSON.
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE users MODIFY mfa_recovery_codes LONGTEXT NULL');
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->text('mfa_recovery_codes')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE users MODIFY mfa_recovery_codes JSON NULL');
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->text('mfa_recovery_codes')->nullable()->change();
            });
        }
    }
};
