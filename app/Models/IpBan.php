<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class IpBan extends Model
{
    use HasFactory;

    protected $fillable = [
        'ip',
        'banned_until',
        'reason',
        'incident_type',
        'metadata',
        'is_active',
        'auto_unbanned_at',
    ];

    protected $casts = [
        'metadata' => 'array',
        'banned_until' => 'datetime',
        'auto_unbanned_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    /**
     * Scope to get only active bans.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get bans that are still valid (not expired).
     */
    public function scopeValid($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('banned_until')
              ->orWhere('banned_until', '>', now());
        });
    }

    /**
     * Check if the ban is currently active.
     */
    public function isActive(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        if ($this->banned_until && $this->banned_until->isPast()) {
            return false;
        }

        return true;
    }

    /**
     * Deactivate the ban.
     */
    public function deactivate(): void
    {
        $this->is_active = false;
        $this->auto_unbanned_at = now();
        $this->save();
    }
}
