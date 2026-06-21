<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create audit_logs table in public schema for super admin activities.
     * This is separate from tenant audit_logs which track tenant-specific activities.
     */
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action');
            $table->string('severity')->nullable();
            $table->string('session_id')->nullable();
            $table->nullableMorphs('auditable');
            $table->text('ip')->nullable();          // stored encrypted
            $table->text('user_agent')->nullable();  // stored encrypted
            $table->text('meta')->nullable();        // stored encrypted — must be text, not json
            $table->json('geolocation')->nullable();
            $table->json('device_info')->nullable();
            $table->unsignedBigInteger('biller_id')->nullable();
            $table->string('checksum')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
