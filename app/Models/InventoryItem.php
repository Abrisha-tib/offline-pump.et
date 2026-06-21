<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'sku',
        'description',
        'unit_cost',
        'reorder_level',
        'current_stock',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'unit_cost' => 'decimal:2',
        'current_stock' => 'integer',
        'reorder_level' => 'integer',
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(InventoryCategory::class, 'category_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryStockMovement::class, 'item_id')->orderByDesc('created_at');
    }

    public function serials(): HasMany
    {
        return $this->hasMany(InventorySerial::class, 'item_id')->orderBy('serial_number');
    }

    public function availableSerials(): HasMany
    {
        return $this->hasMany(InventorySerial::class, 'item_id')->where('status', 'in_stock')->orderBy('serial_number');
    }

    public function syncStockFromSerials(): void
    {
        $this->update([
            'current_stock' => $this->serials()->where('status', 'in_stock')->count(),
        ]);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isLowStock(): bool
    {
        return $this->current_stock <= $this->reorder_level;
    }

    public function stockValue(): float
    {
        return (float) ($this->current_stock * ($this->unit_cost ?? 0));
    }
}
