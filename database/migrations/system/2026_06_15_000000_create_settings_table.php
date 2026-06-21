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
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            
            // Nullable tenant_id: NULL = Platform Default (Super Admin level)
            // Non-NULL = Tenant-specific override
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->foreign('tenant_id')->references('id')->on('billers')->onDelete('cascade');
            
            // Setting key (e.g., 'BILL_DAILY_QUOTA', 'PAYMENT_ADJUSTMENT_APPROVAL_THRESHOLD')
            $table->string('key')->index();
            
            // Setting value (stored as string, cast to appropriate type)
            $table->text('value');
            
            // Value type for proper casting (string, integer, float, boolean, json)
            $table->string('value_type')->default('string');
            
            // Human-readable description
            $table->string('description')->nullable();
            
            // For platform-level settings that act as hard caps
            $table->boolean('is_hard_cap')->default(false);
            
            // Track who made the change
            $table->unsignedBigInteger('created_by')->nullable();
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');
            
            $table->timestamps();
            
            // Unique constraint: One setting per tenant (or platform if tenant_id is null)
            $table->unique(['tenant_id', 'key']);
            
            // Index for efficient lookups
            $table->index(['tenant_id', 'key']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
