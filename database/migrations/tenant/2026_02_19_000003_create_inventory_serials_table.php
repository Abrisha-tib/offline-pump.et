<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_serials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('inventory_items')->cascadeOnDelete();
            $table->string('serial_number');
            $table->enum('status', ['in_stock', 'installed', 'damaged', 'returned', 'disposed'])->default('in_stock');
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->date('installation_date')->nullable();
            $table->date('warranty_expiry')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('public.users');
            $table->timestamps();

            $table->unique('serial_number');
            $table->index(['item_id', 'status']);
            $table->index('customer_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_serials');
    }
};
