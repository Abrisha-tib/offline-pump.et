<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;

class AuditAlertLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'audit_alert_id',
        'audit_log_id',
        'message',
        'matched_conditions',
        'notification_sent',
    ];

    protected $casts = [
        'matched_conditions' => 'array',
        'notification_sent' => 'boolean',
    ];

    public function alert(): BelongsTo
    {
        return $this->belongsTo(AuditAlert::class, 'audit_alert_id');
    }

    public function auditLog(): BelongsTo
    {
        return $this->belongsTo(AuditLog::class);
    }
    protected function message(): Attribute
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

    protected function matchedConditions(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if ($value === null) {
                    return [];
                }

                try {
                    $json = Crypt::decryptString($value);
                    $decoded = json_decode($json, true);

                    return is_array($decoded) ? $decoded : [];
                } catch (DecryptException $e) {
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
}
