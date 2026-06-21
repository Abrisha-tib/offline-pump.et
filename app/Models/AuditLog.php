<?php

namespace App\Models;

use App\Models\Concerns\TenantScoped;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

class AuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'biller_id',
        'user_id',
        'action',
        'severity',
        'session_id',
        'auditable_type',
        'auditable_id',
        'ip',
        'user_agent',
        'geolocation',
        'device_info',
        'meta',
        'checksum',
        'archived_at',
    ];

    protected $casts = [
        'geolocation' => 'array',
        'device_info' => 'array',
        'archived_at' => 'datetime',
    ];

    protected function ip(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if ($value === null) {
                    return null;
                }

                try {
                    return Crypt::decryptString($value);
                } catch (DecryptException $e) {
                    return $value;
                }
            },
            set: fn ($value) => $value === null ? null : Crypt::encryptString((string) $value),
        );
    }

    protected function userAgent(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if ($value === null) {
                    return null;
                }

                try {
                    return Crypt::decryptString($value);
                } catch (DecryptException $e) {
                    return $value;
                }
            },
            set: fn ($value) => $value === null ? null : Crypt::encryptString((string) $value),
        );
    }

    protected function meta(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if ($value === null) {
                    return [];
                }

                // New rows: encrypted JSON string
                try {
                    $json = Crypt::decryptString($value);
                    $decoded = json_decode($json, true);

                    return is_array($decoded) ? $decoded : [];
                } catch (DecryptException $e) {
                    // Legacy rows: might be plain JSON
                    $decoded = json_decode($value, true);

                    return is_array($decoded) ? $decoded : [];
                }
            },
            set: function ($value) {
                if ($value === null) {
                    return null;
                }

                $json = json_encode($value);

                return $json === false ? null : Crypt::encryptString($json);
            },
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function biller(): BelongsTo
    {
        return $this->belongsTo(Biller::class);
    }

    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    public function views(): HasMany
    {
        return $this->hasMany(AuditLogView::class);
    }

    public function getActionLabelAttribute(): string
    {
        $map = [
            'customer.created' => 'Customer created',
            'customer.updated' => 'Customer updated',
            'customer.deleted' => 'Customer deleted',
            'customer.status_changed' => 'Customer status changed',
            'customer.meter_changed' => 'Customer meter number changed',

            'bill.created' => 'Bill created',
            'bill.updated' => 'Bill updated',
            'bill.deleted' => 'Bill deleted',
            'bill.status_changed' => 'Bill status changed',
            'bill.penalty_applied' => 'Bill penalty applied',

            'payment.viewed_list' => 'Viewed payments list',
            'payment.viewed' => 'Viewed payment',
            'payment.status_changed' => 'Changed payment status',

            'report.viewed' => 'Viewed reports',

            'auth.login' => 'Logged in',
            'auth.logout' => 'Logged out',
            'auth.login_failed' => 'Failed login attempt',
            'auth.unauthorized_tenant' => 'Unauthorized tenant login attempt',

            'telebirr.confirmation_received' => 'Telebirr confirmation received',
            
            'user.role_changed' => 'User role changed',
            'user.created' => 'User created',
            'user.updated' => 'User updated',
            'user.deleted' => 'User deleted',
            'user.password_changed' => 'Password changed',
            'user.mfa_enabled' => 'MFA enabled',
            'user.mfa_disabled' => 'MFA disabled',
            
            'biller.created' => 'Biller created',
            'biller.updated' => 'Biller updated',
            'biller.deleted' => 'Biller deleted',
            
            'config.updated' => 'Configuration updated',
            'export.generated' => 'Export generated',
            'bulk.operation' => 'Bulk operation performed',
            
            'receipt.viewed' => 'Receipt viewed',
            'receipt.downloaded' => 'Receipt downloaded',
        ];

        return $map[$this->action]
            ?? Str::headline(str_replace('.', ' ', $this->action));
    }

    public function getSeverityColorAttribute(): string
    {
        return match ($this->severity) {
            'critical' => 'danger',
            'high' => 'warning',
            'medium' => 'info',
            default => 'secondary',
        };
    }

    public function getSeverityBadgeAttribute(): string
    {
        return match ($this->severity) {
            'critical' => '<span class="badge bg-danger">Critical</span>',
            'high' => '<span class="badge bg-warning">High</span>',
            'medium' => '<span class="badge bg-info">Medium</span>',
            default => '<span class="badge bg-secondary">Low</span>',
        };
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($log) {
            // Store biller_id for cross-tenant audit log visibility
            if (!$log->biller_id) {
                $log->biller_id = \App\Support\Tenant::id();
            }
        });

        static::created(function ($log) {
            // Record initial checksum for integrity verification
            $log->update(['checksum' => $log->generateChecksum()]);
        });

        static::deleted(function ($log) {
            // Alert when audit log is deleted (security incident)
            \App\Services\LogChannelService::logCriticalIncident('audit_log_deleted', [
                'log_id' => $log->id,
                'action' => $log->action,
                'user_id' => $log->user_id,
                'deleted_by' => auth()->id(),
                'deleted_at' => now()->toIso8601String(),
            ]);
        });

        static::updated(function ($log) {
            // Detect log tampering - skip if this is initial checksum being set
            $originalChecksum = $log->getOriginal('checksum');
            $isInitialChecksum = $originalChecksum === null && $log->checksum !== null;

            if (!$isInitialChecksum && ($log->isDirty('checksum') || $log->isDirty('action') || $log->isDirty('meta'))) {
                \App\Services\LogChannelService::logCriticalIncident('audit_log_tampered', [
                    'log_id' => $log->id,
                    'original_checksum' => $originalChecksum,
                    'new_checksum' => $log->checksum,
                    'changed_fields' => array_keys($log->getDirty()),
                    'updated_by' => auth()->id(),
                ]);
            }
        });
    }

    public function generateChecksum(): string
    {
        $data = [
            $this->id,
            $this->user_id,
            // biller context is now implicit via schema — use schema name for checksum integrity
            \App\Support\Tenant::schema(),
            $this->action,
            $this->auditable_type,
            $this->auditable_id,
            $this->created_at?->timestamp,
        ];

        return hash('sha256', implode('|', $data));
    }

    public function verifyIntegrity(): bool
    {
        if (!$this->checksum) {
            return false;
        }

        return $this->checksum === $this->generateChecksum();
    }

    public function regenerateChecksum(): void
    {
        $this->update(['checksum' => $this->generateChecksum()]);
    }
}
