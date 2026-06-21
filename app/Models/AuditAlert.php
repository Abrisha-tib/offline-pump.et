<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;

class AuditAlert extends Model
{
    use HasFactory;

    protected $fillable = [
        'biller_id',
        'name',
        'description',
        'conditions',
        'notification_channels',
        'recipients',
        'is_active',
        'last_triggered_at',
    ];

    protected $casts = [
        'conditions' => 'array',
        'notification_channels' => 'array',
        'recipients' => 'array',
        'is_active' => 'boolean',
        'last_triggered_at' => 'datetime',
    ];

    public function biller(): BelongsTo
    {
        return $this->belongsTo(Biller::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(AuditAlertLog::class);
    }

    protected function name(): Attribute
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

    protected function description(): Attribute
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

    protected function conditions(): Attribute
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

    protected function notificationChannels(): Attribute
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

    protected function recipients(): Attribute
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
