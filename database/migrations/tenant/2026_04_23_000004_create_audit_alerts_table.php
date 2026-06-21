<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Alert configuration for real-time monitoring
        Schema::create('audit_alerts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->json('conditions'); // e.g., {"action": "auth.login_failed", "threshold": 5, "window": "5 minutes"}
            $table->json('notification_channels'); // e.g., ["email", "slack"]
            $table->json('recipients'); // e.g., ["admin@example.com"]
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_triggered_at')->nullable();
            $table->timestamps();

            $table->index('is_active');
        });
        
        // Alert history
        Schema::create('audit_alert_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('audit_alert_id')->constrained('audit_alerts')->cascadeOnDelete();
            $table->foreignId('audit_log_id')->nullable()->constrained('audit_logs')->nullOnDelete();
            $table->text('message');
            $table->json('matched_conditions');
            $table->boolean('notification_sent')->default(false);
            $table->timestamps();
            
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_alert_logs');
        Schema::dropIfExists('audit_alerts');
    }
};
