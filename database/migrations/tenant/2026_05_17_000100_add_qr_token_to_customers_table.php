<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            // Unique, opaque token that is encoded into the customer QR code.
            // Using a 64-char hex string (32 random bytes) gives 256 bits of entropy —
            // effectively impossible to brute-force even without rate limiting.
            $table->string('qr_token', 64)->nullable()->unique()->after('reference_code');
        });

        // Back-fill existing customers so every row has a token immediately.
        // Done in PHP to guarantee uniqueness without a DB-level loop.
        $existing = \DB::table('customers')->whereNull('qr_token')->pluck('id');
        foreach ($existing as $id) {
            \DB::table('customers')
                ->where('id', $id)
                ->update(['qr_token' => bin2hex(random_bytes(32))]);
        }
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('qr_token');
        });
    }
};
