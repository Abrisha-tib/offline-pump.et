<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BillerSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    public function edit()
    {
        $biller = \App\Support\Tenant::get();
        $defaultSlabs = [
            ['limit' => 5, 'rate' => 2.50],
            ['limit' => 15, 'rate' => 4.00],
            ['limit' => 30, 'rate' => 6.50],
            ['limit' => null, 'rate' => 10.00],
        ];

        // Explicitly query BillerSetting directly to ensure it loads correctly from tenant schema
        $setting = BillerSetting::where('tenant_id', $biller?->id)->first()
            ?? new BillerSetting([
                'tenant_id' => $biller?->id,
                'due_date_offset_days' => 15,
                'bill_hold_hours' => 48,
                'penalty_grace_period_days' => 0,
                'penalty_type' => 'flat',
                'penalty_amount' => 0,
                'penalty_percentage' => null,
                'locale' => 'en',
                'timezone' => 'Africa/Addis_Ababa',
                'date_format' => 'd/m/Y',
                'currency_display' => 'code',
                'pricing_slabs_personnel' => $defaultSlabs,
                'pricing_slabs_company' => $defaultSlabs,
                'pricing_slabs_government' => $defaultSlabs,
                'pricing_slabs_industry' => $defaultSlabs,
                'meter_rent_per_inch_personnel' => 0,
                'meter_rent_per_inch_company' => 0,
                'meter_rent_per_inch_government' => 0,
                'meter_rent_per_inch_industry' => 0,
            ]);

        return view('admin.settings.edit', compact('setting'));
    }

    public function update(Request $request)
    {
        $biller = \App\Support\Tenant::get();

        $data = $request->validate([
            'due_date_offset_days' => 'required|integer|min:1|max:90',
            'bill_hold_hours'      => 'required|integer|min:0|max:168',
            'penalty_grace_period_days' => 'required|integer|min:0|max:365',
            'penalty_type' => 'required|in:flat,daily,percentage',
            'penalty_amount' => 'required_if:penalty_type,flat,daily|nullable|numeric|min:0',
            'penalty_percentage' => 'required_if:penalty_type,percentage|nullable|numeric|min:0|max:100',
            'locale' => 'required|in:en,am',
            'timezone' => 'required|in:Africa/Addis_Ababa,America/New_York,Europe/London',
            'date_format' => 'required|in:d/m/Y,m/d/Y,Y-m-d,d-m-Y',
            'currency_display' => 'required|in:code,name',
            'pricing_slabs_personnel' => 'required|array|min:1',
            'pricing_slabs_personnel.*.limit' => 'nullable|numeric|min:0',
            'pricing_slabs_personnel.*.rate' => 'required|numeric|min:0',
            'pricing_slabs_company' => 'required|array|min:1',
            'pricing_slabs_company.*.limit' => 'nullable|numeric|min:0',
            'pricing_slabs_company.*.rate' => 'required|numeric|min:0',
            'pricing_slabs_government' => 'required|array|min:1',
            'pricing_slabs_government.*.limit' => 'nullable|numeric|min:0',
            'pricing_slabs_government.*.rate' => 'required|numeric|min:0',
            'pricing_slabs_industry' => 'required|array|min:1',
            'pricing_slabs_industry.*.limit' => 'nullable|numeric|min:0',
            'pricing_slabs_industry.*.rate' => 'required|numeric|min:0',
            'meter_rent_per_inch_personnel' => 'required|numeric|min:0',
            'meter_rent_per_inch_company' => 'required|numeric|min:0',
            'meter_rent_per_inch_government' => 'required|numeric|min:0',
            'meter_rent_per_inch_industry' => 'required|numeric|min:0',
            'allow_manual_meter_entry' => 'nullable|boolean',
            'require_meter_photo' => 'nullable|boolean',
            'store_meter_photos' => 'nullable|boolean',
            'org_name_en' => 'nullable|string|max:255',
            'org_name_am' => 'nullable|string|max:255',
            'org_phone' => 'nullable|string|max:50',
            'org_email' => 'nullable|email|max:255',
            'org_address_en' => 'nullable|string|max:500',
            'org_address_am' => 'nullable|string|max:500',
            'org_tin' => 'nullable|string|max:50',
            'org_logo' => 'nullable|mimes:png,jpg,jpeg,svg|max:2048',
            'org_stamp' => 'nullable|mimes:png,jpg,jpeg,svg|max:2048',
        ]);

        // Update or create settings and capture the result
        $setting = BillerSetting::updateOrCreate(
            ['tenant_id' => $biller->id],
            [
                'due_date_offset_days' => $data['due_date_offset_days'],
                'bill_hold_hours'      => $data['bill_hold_hours'],
                'penalty_grace_period_days' => $data['penalty_grace_period_days'],
                'penalty_type' => $data['penalty_type'],
                'penalty_amount' => $data['penalty_amount'] ?? 0,
                'penalty_percentage' => $data['penalty_percentage'] ?? null,
                'locale' => $data['locale'],
                'timezone' => $data['timezone'],
                'date_format' => $data['date_format'],
                'currency_display' => $data['currency_display'],
                'pricing_slabs_personnel' => $this->formatPricingSlabs($data['pricing_slabs_personnel']),
                'pricing_slabs_company' => $this->formatPricingSlabs($data['pricing_slabs_company']),
                'pricing_slabs_government' => $this->formatPricingSlabs($data['pricing_slabs_government']),
                'pricing_slabs_industry' => $this->formatPricingSlabs($data['pricing_slabs_industry']),
                'meter_rent_per_inch_personnel' => $data['meter_rent_per_inch_personnel'] ?? 0,
                'meter_rent_per_inch_company' => $data['meter_rent_per_inch_company'] ?? 0,
                'meter_rent_per_inch_government' => $data['meter_rent_per_inch_government'] ?? 0,
                'meter_rent_per_inch_industry' => $data['meter_rent_per_inch_industry'] ?? 0,
                'allow_manual_meter_entry' => $request->boolean('allow_manual_meter_entry'),
                'require_meter_photo'      => $request->boolean('require_meter_photo'),
                'store_meter_photos'       => $request->boolean('store_meter_photos'),
                'org_name_en' => $data['org_name_en'] ?? null,
                'org_name_am' => $data['org_name_am'] ?? null,
                'org_phone' => $data['org_phone'] ?? null,
                'org_email' => $data['org_email'] ?? null,
                'org_address_en' => $data['org_address_en'] ?? null,
                'org_address_am' => $data['org_address_am'] ?? null,
                'org_tin' => $data['org_tin'] ?? null,
            ]
        );

        // Handle file uploads - use the setting instance from updateOrCreate

        if ($request->boolean('remove_org_logo')) {
            if ($setting->org_logo_path) {
                Storage::disk('public')->delete($setting->org_logo_path);
            }
            $setting->org_logo_path = null;
        } elseif ($request->hasFile('org_logo')) {
            if ($setting->org_logo_path) {
                Storage::disk('public')->delete($setting->org_logo_path);
            }
            $setting->org_logo_path = $request->file('org_logo')->store('org/logos', 'public');
        }

        if ($request->boolean('remove_org_stamp')) {
            if ($setting->org_stamp_path) {
                Storage::disk('public')->delete($setting->org_stamp_path);
            }
            $setting->org_stamp_path = null;
        } elseif ($request->hasFile('org_stamp')) {
            if ($setting->org_stamp_path) {
                Storage::disk('public')->delete($setting->org_stamp_path);
            }
            $setting->org_stamp_path = $request->file('org_stamp')->store('org/stamps', 'public');
        }

        $setting->save();

        // Sync session locale with setting so it applies immediately
        Session::put('locale', $data['locale']);
        Session::save();

        return redirect()->route('settings.edit')->with('status', __('settings.saved'));
    }

    /**
     * Format pricing slabs for storage - convert empty limits to null
     */
    private function formatPricingSlabs(array $slabs): array
    {
        return array_map(function ($slab) {
            return [
                'limit' => empty($slab['limit']) ? null : (float) $slab['limit'],
                'rate' => (float) $slab['rate'],
            ];
        }, $slabs);
    }
}
