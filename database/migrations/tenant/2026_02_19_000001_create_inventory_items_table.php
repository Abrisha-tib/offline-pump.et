<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('inventory_categories')->cascadeOnDelete();
            $table->string('name');
            $table->string('sku')->nullable();
            $table->text('description')->nullable();
            $table->decimal('unit_cost', 12, 2)->nullable();
            $table->integer('reorder_level')->default(10);
            $table->integer('current_stock')->default(0);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('public.users');
            $table->timestamps();

            $table->index('category_id');
            $table->index('sku');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_items');
    }
};
