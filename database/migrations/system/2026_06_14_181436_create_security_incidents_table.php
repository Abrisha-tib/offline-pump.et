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
        Schema::create('security_incidents', function (Blueprint $table) {
            $table->id();
            $table->string('ip')->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('incident_type')->index();
            $table->string('severity')->default('medium')->index();
            $table->json('metadata')->nullable();
            $table->string('user_agent')->nullable();
            $table->string('url')->nullable();
            $table->timestamp('occurred_at')->index();
            $table->timestamps();

            $table->index(['ip', 'incident_type']);
            $table->index(['user_id', 'incident_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('security_incidents');
    }
};
