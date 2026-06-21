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
        // Clean up any orphaned indexes from previous failed migrations
        DB::statement('DROP INDEX IF EXISTS ip_bans_banned_until_index CASCADE');
        DB::statement('DROP INDEX IF EXISTS ip_bans_ip_index CASCADE');
        DB::statement('DROP INDEX IF EXISTS ip_bans_ip_is_active_index CASCADE');
        DB::statement('DROP INDEX IF EXISTS ip_bans_is_active_index CASCADE');

        Schema::create('ip_bans', function (Blueprint $table) {
            $table->id();
            $table->string('ip')->index();
            $table->timestamp('banned_until')->nullable()->index();
            $table->string('reason')->default('security_incident');
            $table->string('incident_type')->nullable();
            $table->json('metadata')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('auto_unbanned_at')->nullable();
            $table->timestamps();

            $table->index(['ip', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ip_bans');
    }
};
