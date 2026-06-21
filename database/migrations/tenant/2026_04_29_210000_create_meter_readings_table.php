<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meter_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->decimal('previous_reading', 12, 2)->nullable();
            $table->decimal('current_reading', 12, 2);
            $table->decimal('consumption', 12, 2);
            $table->date('reading_date');
            $table->enum('status', ['pending', 'billed', 'estimated', 'flagged'])->default('pending');
            $table->string('meter_image_path')->nullable();
            $table->foreignId('read_by')->nullable()->constrained('public.users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('bill_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            // Index for efficient queries
            $table->index('reading_date');
            $table->index(['customer_id', 'reading_date']);
            $table->index(['customer_id', 'status']);

            // Prevent duplicate readings for same customer on same day
            $table->unique(['customer_id', 'reading_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meter_readings');
    }
};
