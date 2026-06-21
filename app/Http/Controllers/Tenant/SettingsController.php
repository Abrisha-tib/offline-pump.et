<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Services\SettingsService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

/**
 * Tenant Admin Settings Controller
 *
 * Allows tenant administrators to manage their own tenant-specific settings
 * within the platform's hard cap constraints.
 */
class SettingsController extends Controller
{
    private SettingsService $settingsService;

    public function __construct(SettingsService $settingsService)
    {
        $this->settingsService = $settingsService;
        $this->middleware('can:manage_tenant_settings');
    }

    /**
     * Get all settings for the current tenant (including platform defaults).
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        $tenantId = Auth::user()->biller_id;
        
        if (!$tenantId) {
            return response()->json([
                'message' => 'User is not associated with a tenant',
            ], 403);
        }

        $settings = $this->settingsService->getAllTenantSettings($tenantId);

        return response()->json([
            'tenant_id' => $tenantId,
            'settings' => $settings,
        ]);
    }

    /**
     * Bulk update tenant settings.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function bulkUpdate(Request $request): JsonResponse
    {
        $tenantId = Auth::user()->biller_id;

        if (!$tenantId) {
            return response()->json([
                'message' => 'User is not associated with a tenant',
            ], 403);
        }

        $request->validate([
            'settings' => 'required|array',
            'settings.*' => 'required',
        ]);

        try {
            $updatedSettings = $this->settingsService->bulkUpdateTenantSettings(
                tenantId: $tenantId,
                settings: $request->settings,
                userId: Auth::id(),
            );

            return response()->json([
                'message' => 'Settings updated successfully',
                'settings' => $updatedSettings,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to bulk update settings',
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Get a specific setting value for the current tenant.
     *
     * @param string $key
     * @return JsonResponse
     */
    public function show(string $key): JsonResponse
    {
        $tenantId = Auth::user()->biller_id;
        
        if (!$tenantId) {
            return response()->json([
                'message' => 'User is not associated with a tenant',
            ], 403);
        }

        $value = $this->settingsService->get($key, $tenantId);
        $platformDefault = $this->settingsService->getPlatformSetting($key);
        $hardCap = $this->settingsService->getHardCap($key);

        // Check if tenant has a custom override
        $tenantOverride = \App\Models\Setting::where('key', $key)
            ->where('tenant_id', $tenantId)
            ->first();

        return response()->json([
            'key' => $key,
            'value' => $value,
            'platform_default' => $platformDefault,
            'hard_cap' => $hardCap,
            'has_custom_override' => $tenantOverride !== null,
            'is_hard_cap' => $tenantOverride?->is_hard_cap ?? false,
        ]);
    }

    /**
     * Update a tenant-specific setting.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function update(Request $request): JsonResponse
    {
        $tenantId = Auth::user()->biller_id;
        
        if (!$tenantId) {
            return response()->json([
                'message' => 'User is not associated with a tenant',
            ], 403);
        }

        $request->validate([
            'key' => 'required|string',
            'value' => 'required',
        ]);

        // Validate setting key exists
        if (!$this->settingsService->isValidSettingKey($request->key)) {
            return response()->json([
                'message' => 'Invalid setting key',
                'error' => "Setting key '{$request->key}' does not exist in platform schema",
            ], 422);
        }

        // Validate and convert value type
        $validation = $this->settingsService->validateSettingValue($request->key, $request->value);
        if (!$validation['valid']) {
            return response()->json([
                'message' => 'Invalid value type',
                'error' => $validation['error'],
                'expected_type' => $validation['type'],
            ], 422);
        }

        try {
            $setting = $this->settingsService->setTenantSetting(
                key: $request->key,
                tenantId: $tenantId,
                value: $validation['converted_value'],
                userId: Auth::id(),
                description: null, // Tenant admins cannot set descriptions
            );

            return response()->json([
                'message' => 'Setting updated successfully',
                'setting' => [
                    'key' => $setting->key,
                    'value' => $setting->getTypedValue(),
                    'platform_default' => $this->settingsService->getPlatformSetting($request->key),
                    'hard_cap' => $this->settingsService->getHardCap($request->key),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update setting',
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Delete a tenant-specific setting (revert to platform default).
     *
     * @param string $key
     * @return JsonResponse
     */
    public function destroy(string $key): JsonResponse
    {
        $tenantId = Auth::user()->biller_id;
        
        if (!$tenantId) {
            return response()->json([
                'message' => 'User is not associated with a tenant',
            ], 403);
        }

        try {
            $deleted = $this->settingsService->deleteTenantSetting(
                key: $key,
                tenantId: $tenantId,
                userId: Auth::id(),
            );

            if (!$deleted) {
                return response()->json([
                    'message' => 'Setting not found or already using platform default',
                ], 404);
            }

            return response()->json([
                'message' => 'Setting reverted to platform default successfully',
                'platform_default' => $this->settingsService->get($key, null),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to revert setting',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get platform hard caps (read-only for tenant admins).
     *
     * @return JsonResponse
     */
    public function getHardCaps(): JsonResponse
    {
        $hardCaps = \App\Models\Setting::whereNull('tenant_id')
            ->where('is_hard_cap', true)
            ->get()
            ->mapWithKeys(function ($setting) {
                return [$setting->key => $setting->getTypedValue()];
            })
            ->toArray();

        return response()->json([
            'hard_caps' => $hardCaps,
        ]);
    }

    /**
     * Get audit trail for tenant's setting changes.
     *
     * @param string|null $key
     * @return JsonResponse
     */
    public function getAudit(?string $key = null): JsonResponse
    {
        $tenantId = Auth::user()->biller_id;
        
        if (!$tenantId) {
            return response()->json([
                'message' => 'User is not associated with a tenant',
            ], 403);
        }

        $query = \App\Models\AuditLog::where('action', 'tenant_setting_updated')
            ->where('meta->tenant_id', $tenantId);

        if ($key) {
            $query->where('meta->key', $key);
        }

        $auditLogs = $query->orderBy('created_at', 'desc')
            ->limit(50)
            ->get();

        return response()->json([
            'tenant_id' => $tenantId,
            'key' => $key,
            'audit_logs' => $auditLogs,
        ]);
    }
}
