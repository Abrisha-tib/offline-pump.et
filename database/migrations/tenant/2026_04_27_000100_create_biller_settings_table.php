<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('biller_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('public.billers')->onDelete('cascade');
            $table->integer('penalty_grace_period_days')->default(0);
            $table->enum('penalty_type', ['flat', 'daily', 'percentage'])->default('flat');
            $table->decimal('penalty_amount', 12, 2)->default(0);
            $table->decimal('penalty_percentage', 5, 2)->nullable();
            $table->timestamps();

            $table->unique('tenant_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('biller_settings');
    }
};
