<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BillerSetting extends Model
{
    protected $fillable = [
        'tenant_id',
        'due_date_offset_days',
        'bill_hold_hours',
        'penalty_grace_period_days',
        'penalty_type',
        'penalty_amount',
        'penalty_percentage',
        'locale',
        'timezone',
        'date_format',
        'currency_display',
        'pricing_slabs_personnel',
        'pricing_slabs_company',
        'pricing_slabs_government',
        'pricing_slabs_industry',
        'meter_rent_per_inch_personnel',
        'meter_rent_per_inch_company',
        'meter_rent_per_inch_government',
        'meter_rent_per_inch_industry',
        'allow_manual_meter_entry',
        'require_meter_photo',
        'store_meter_photos',
        'org_name_en',
        'org_name_am',
        'org_phone',
        'org_email',
        'org_address_en',
        'org_address_am',
        'org_logo_path',
        'org_stamp_path',
        'org_tin',
    ];

    protected $casts = [
        'tenant_id' => 'integer',
        'due_date_offset_days' => 'integer',
        'bill_hold_hours' => 'integer',
        'penalty_grace_period_days' => 'integer',
        'penalty_amount' => 'decimal:2',
        'penalty_percentage' => 'decimal:2',
        'pricing_slabs_personnel' => 'array',
        'pricing_slabs_company' => 'array',
        'pricing_slabs_government' => 'array',
        'pricing_slabs_industry' => 'array',
        'meter_rent_per_inch_personnel' => 'decimal:2',
        'meter_rent_per_inch_company' => 'decimal:2',
        'meter_rent_per_inch_government' => 'decimal:2',
        'meter_rent_per_inch_industry' => 'decimal:2',
        'allow_manual_meter_entry' => 'boolean',
        'require_meter_photo'      => 'boolean',
        'store_meter_photos'       => 'boolean',
    ];

    /**
     * Get the full URL for the organization logo.
     */
    public function logoUrl(): ?string
    {
        return $this->org_logo_path ? asset('storage/' . $this->org_logo_path) : null;
    }

    /**
     * Get the full URL for the organization stamp.
     */
    public function stampUrl(): ?string
    {
        return $this->org_stamp_path ? asset('storage/' . $this->org_stamp_path) : null;
    }

    public function biller()
    {
        return $this->belongsTo(Biller::class);
    }

    protected function orgPhone(): Attribute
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

    protected function orgEmail(): Attribute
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

    protected function orgAddressEn(): Attribute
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

    protected function orgAddressAm(): Attribute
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

    protected function orgTin(): Attribute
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
}
