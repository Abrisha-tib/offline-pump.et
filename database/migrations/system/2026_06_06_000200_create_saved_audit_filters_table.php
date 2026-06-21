<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create saved_audit_filters table in public schema for super admin activities.
     * This is separate from tenant saved_audit_filters which track tenant-specific filters.
     */
    public function up(): void
    {
        // Allow users to save frequently used filters
        Schema::create('saved_audit_filters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->json('filters');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            
            $table->index(['user_id', 'is_default']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_audit_filters');
    }
};
