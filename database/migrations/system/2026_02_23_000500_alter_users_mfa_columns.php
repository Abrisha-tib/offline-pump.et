<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Encrypted casts can exceed VARCHAR(255). Use TEXT.
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE users MODIFY mfa_secret TEXT NULL');
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->text('mfa_secret')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE users MODIFY mfa_secret VARCHAR(255) NULL');
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->string('mfa_secret', 255)->nullable()->change();
            });
        }
    }
};
