<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class DeviceFingerprintService
{
    /**
     * Generate a device fingerprint from request data.
     */
    public function generateFingerprint(Request $request): string
    {
        $userAgent = $request->userAgent() ?? '';
        $acceptLanguage = $request->header('Accept-Language') ?? '';
        $acceptEncoding = $request->header('Accept-Encoding') ?? '';
        $accept = $request->header('Accept') ?? '';
        
        // Create a hash from device characteristics
        $fingerprintData = implode('|', [
            $userAgent,
            $acceptLanguage,
            $acceptEncoding,
            $accept,
        ]);
        
        return hash('sha256', $fingerprintData);
    }

    /**
     * Check if a device fingerprint is suspicious or new for a user.
     */
    public function isSuspiciousDevice(string $fingerprint, ?int $userId): bool
    {
        if (!$userId) {
            return false; // Guest users - no device tracking
        }

        $cacheKey = "user_devices:{$userId}";
        $knownDevices = Cache::get($cacheKey, []);

        // If this is a new device, it's potentially suspicious
        if (!in_array($fingerprint, $knownDevices)) {
            return true;
        }

        return false;
    }

    /**
     * Register a device fingerprint for a user.
     */
    public function registerDevice(string $fingerprint, int $userId, int $ttlMinutes = 43200): void
    {
        $cacheKey = "user_devices:{$userId}";
        $knownDevices = Cache::get($cacheKey, []);

        if (!in_array($fingerprint, $knownDevices)) {
            $knownDevices[] = $fingerprint;
            Cache::put($cacheKey, $knownDevices, now()->addMinutes($ttlMinutes));
        }
    }

    /**
     * Get device fingerprint count for a user.
     */
    public function getDeviceCount(int $userId): int
    {
        $cacheKey = "user_devices:{$userId}";
        return count(Cache::get($cacheKey, []));
    }

    /**
     * Check if device count exceeds threshold.
     */
    public function exceedsDeviceThreshold(int $userId, int $threshold = 5): bool
    {
        return $this->getDeviceCount($userId) > $threshold;
    }
}
