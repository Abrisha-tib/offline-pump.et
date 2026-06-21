<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Services\SettingsService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

/**
 * Super Admin Settings Controller
 *
 * Manages platform-wide settings and tenant-specific overrides.
 * Provides full administrative control over the hierarchical settings system.
 */
class SettingsController extends Controller
{
    private SettingsService $settingsService;

    public function __construct(SettingsService $settingsService)
    {
        $this->settingsService = $settingsService;
        $this->middleware('role:super-admin');
    }

    /**
     * Get all platform settings.
     *
     * @return JsonResponse
     */
    public function getPlatformSettings(): JsonResponse
    {
        $settings = $this->settingsService->getAllPlatformSettings();

        return response()->json([
            'settings' => $settings,
        ]);
    }

    /**
     * Get platform settings metadata (schema).
     *
     * @return JsonResponse
     */
    public function getPlatformMetadata(): JsonResponse
    {
        $metadata = $this->settingsService->getPlatformMetadata();

        return response()->json([
            'metadata' => $metadata,
        ]);
    }

    /**
     * Bulk update platform settings.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function bulkUpdatePlatformSettings(Request $request): JsonResponse
    {
        $request->validate([
            'settings' => 'required|array',
            'settings.*' => 'required',
        ]);

        try {
            $updatedSettings = $this->settingsService->bulkUpdatePlatformSettings(
                settings: $request->settings,
                userId: Auth::id(),
            );

            return response()->json([
                'message' => 'Platform settings updated successfully',
                'settings' => $updatedSettings,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to bulk update platform settings',
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Update a platform setting.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function updatePlatformSetting(Request $request): JsonResponse
    {
        $request->validate([
            'key' => 'required|string',
            'value' => 'required',
            'is_hard_cap' => 'sometimes|boolean',
            'description' => 'sometimes|nullable|string',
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
            $setting = $this->settingsService->setPlatformSetting(
                key: $request->key,
                value: $validation['converted_value'],
                userId: Auth::id(),
                isHardCap: $request->boolean('is_hard_cap', false),
                description: $request->input('description'),
            );

            return response()->json([
                'message' => 'Platform setting updated successfully',
                'setting' => $setting,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update platform setting',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get all settings for a specific tenant (including platform defaults).
     *
     * @param int $tenantId
     * @return JsonResponse
     */
    public function getTenantSettings(int $tenantId): JsonResponse
    {
        $settings = $this->settingsService->getAllTenantSettings($tenantId);

        return response()->json([
            'tenant_id' => $tenantId,
            'settings' => $settings,
        ]);
    }

    /**
     * Update a tenant-specific setting.
     *
     * @param Request $request
     * @param int $tenantId
     * @return JsonResponse
     */
    public function updateTenantSetting(Request $request, int $tenantId): JsonResponse
    {
        $request->validate([
            'key' => 'required|string',
            'value' => 'required',
            'description' => 'sometimes|nullable|string',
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
                description: $request->input('description'),
            );

            return response()->json([
                'message' => 'Tenant setting updated successfully',
                'setting' => $setting,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update tenant setting',
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Bulk update tenant settings.
     *
     * @param Request $request
     * @param int $tenantId
     * @return JsonResponse
     */
    public function bulkUpdateTenantSettings(Request $request, int $tenantId): JsonResponse
    {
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
                'message' => 'Tenant settings updated successfully',
                'settings' => $updatedSettings,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to bulk update tenant settings',
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Delete a tenant-specific setting (revert to platform default).
     *
     * @param Request $request
     * @param int $tenantId
     * @param string $key
     * @return JsonResponse
     */
    public function deleteTenantSetting(Request $request, int $tenantId, string $key): JsonResponse
    {
        try {
            $deleted = $this->settingsService->deleteTenantSetting(
                key: $key,
                tenantId: $tenantId,
                userId: Auth::id(),
            );

            if (!$deleted) {
                return response()->json([
                    'message' => 'Tenant setting not found',
                ], 404);
            }

            return response()->json([
                'message' => 'Tenant setting deleted successfully, reverted to platform default',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to delete tenant setting',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Rollback a platform setting to a previous value.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function rollbackPlatformSetting(Request $request): JsonResponse
    {
        $request->validate([
            'key' => 'required|string',
            'audit_log_id' => 'required|integer',
        ]);

        try {
            $setting = $this->settingsService->rollbackPlatformSetting(
                key: $request->key,
                auditLogId: $request->audit_log_id,
                userId: Auth::id(),
            );

            return response()->json([
                'message' => 'Platform setting rolled back successfully',
                'setting' => $setting,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to rollback platform setting',
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Rollback a tenant setting to a previous value.
     *
     * @param Request $request
     * @param int $tenantId
     * @return JsonResponse
     */
    public function rollbackTenantSetting(Request $request, int $tenantId): JsonResponse
    {
        $request->validate([
            'key' => 'required|string',
            'audit_log_id' => 'required|integer',
        ]);

        try {
            $setting = $this->settingsService->rollbackTenantSetting(
                key: $request->key,
                tenantId: $tenantId,
                auditLogId: $request->audit_log_id,
                userId: Auth::id(),
            );

            return response()->json([
                'message' => 'Tenant setting rolled back successfully',
                'setting' => $setting,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to rollback tenant setting',
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Get platform hard caps.
     *
     * @return JsonResponse
     */
    public function getHardCaps(): JsonResponse
    {
        // Query database once to get all hard cap settings
        $hardCapSettings = \App\Models\Setting::whereNull('tenant_id')
            ->where('is_hard_cap', true)
            ->get()
            ->mapWithKeys(function ($setting) {
                return [$setting->key => $setting->getTypedValue()];
            })
            ->toArray();

        return response()->json([
            'hard_caps' => $hardCapSettings,
        ]);
    }

    /**
     * Get complete setting metadata for frontend (descriptions, categories, types, etc).
     *
     * @return JsonResponse
     */
    public function getSettingsMetadata(): JsonResponse
    {
        $metadata = $this->settingsService->getPlatformMetadata();
        $hardCaps = $this->settingsService->getHardCapKeys();
        $categories = $this->settingsService->getSettingCategories();

        return response()->json([
            'metadata' => $metadata,
            'hard_caps' => $hardCaps,
            'categories' => $categories,
        ]);
    }

    /**
     * Get settings audit trail for a specific key.
     *
     * @param string $key
     * @param int|null $tenantId
     * @return JsonResponse
     */
    public function getSettingAudit(string $key, ?int $tenantId = null): JsonResponse
    {
        $auditLogs = \App\Models\AuditLog::where('action', 'like', '%setting_updated%')
            ->where('meta->key', $key)
            ->when($tenantId, function ($query) use ($tenantId) {
                return $query->where('meta->tenant_id', $tenantId);
            })
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get();

        return response()->json([
            'key' => $key,
            'tenant_id' => $tenantId,
            'audit_logs' => $auditLogs,
        ]);
    }
}
