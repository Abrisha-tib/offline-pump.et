<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'key',
        'value',
        'value_type',
        'description',
        'is_hard_cap',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'value' => 'string',
        'is_hard_cap' => 'boolean',
    ];

    /**
     * Get the tenant that owns this setting (if it's a tenant override).
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Biller::class, 'tenant_id');
    }

    /**
     * Get the user who created this setting.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who last updated this setting.
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Scope to get only platform-level settings (tenant_id is null).
     */
    public function scopePlatform($query)
    {
        return $query->whereNull('tenant_id');
    }

    /**
     * Scope to get only tenant-specific settings.
     */
    public function scopeTenant($query, int $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    /**
     * Scope to get only hard cap settings.
     */
    public function scopeHardCaps($query)
    {
        return $query->where('is_hard_cap', true);
    }

    /**
     * Get the typed value of this setting.
     */
    public function getTypedValue(): mixed
    {
        return match ($this->value_type) {
            'integer' => (int) $this->value,
            'float' => (float) $this->value,
            'boolean' => filter_var($this->value, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode($this->value, true),
            'array' => json_decode($this->value, true),
            default => $this->value,
        };
    }

    /**
     * Set the typed value of this setting.
     */
    public function setTypedValue(mixed $value): void
    {
        $this->value_type = gettype($value);
        
        if (is_array($value) || is_object($value)) {
            $this->value = json_encode($value);
            $this->value_type = 'json';
        } elseif (is_bool($value)) {
            $this->value = $value ? '1' : '0';
            $this->value_type = 'boolean';
        } else {
            $this->value = (string) $value;
        }
    }

    /**
     * Check if this is a platform-level setting.
     */
    public function isPlatformSetting(): bool
    {
        return $this->tenant_id === null;
    }

    /**
     * Check if this is a tenant-specific override.
     */
    public function isTenantOverride(): bool
    {
        return $this->tenant_id !== null;
    }
}
