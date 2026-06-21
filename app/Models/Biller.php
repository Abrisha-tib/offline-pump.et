<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Crypt;

class Biller extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'biller_code',
        'merchant_id',
        'active',
    ];

    protected $casts = [
        'active' => 'boolean',
    ];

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

    protected function billerCode(): Attribute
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

    protected function merchantId(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if ($value === null) {
                    return null;
                }

                try {
                    return Crypt::decryptString($value);
                } catch (DecryptException $e) {
                    // Legacy/plaintext or corrupted ciphertext: treat as plaintext to avoid 500s.
                    return $value;
                }
            },
            set: fn ($value) => $value === null ? null : Crypt::encryptString((string) $value),
        );
    }

    /**
     * Customers belong to this biller's tenant schema.
     * Since isolation is via PostgreSQL search_path, this relationship
     * cannot be used directly — use Tenant::runAs($biller, ...) instead.
     *
     * @deprecated Use Tenant::runAs($biller, fn() => Customer::count()) etc.
     */
    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'tenant_id');
    }

    public function setting()
    {
        return $this->hasOne(BillerSetting::class, 'tenant_id');
    }

    /**
     * The public-facing portal URL for this biller.
     * e.g. https://bahirdar_water.palabapay.com
     */
    public function portalUrl(): string
    {
        $subdomain = strtolower($this->biller_code);
        return 'https://' . $subdomain . '.' . config('app.domain');
    }
}
