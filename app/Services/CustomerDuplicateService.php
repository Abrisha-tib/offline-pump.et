<?php

namespace App\Services;

use App\Models\Customer;
use App\Support\Tenant;
use Illuminate\Support\Collection;

class CustomerDuplicateService
{
    /**
     * Check for potential duplicate customers based on provided data
     */
    public function checkDuplicates(array $data, ?int $excludeId = null): array
    {
        $duplicates = collect();
        
        // 1. Name-based search (Base for finding potential duplicates)
        if (!empty($data['name'])) {
            $candidates = Customer::when($excludeId, fn($q) => $q->where('id', '!=', $excludeId))->get();
            $candidates = $candidates->filter(function ($customer) use ($data) {
                return str_contains(strtolower((string) $customer->name), strtolower((string) $data['name']));
            });

            foreach ($candidates as $candidate) {
                $matchTypes = [];
                $riskLevel = 'medium';
                $messages = [];

                // Check for exact name match
                if (strtolower($candidate->name) === strtolower($data['name'])) {
                    $matchTypes[] = 'exact_name';
                    $riskLevel = 'high';
                    $messages[] = 'Exact name match';
                } else {
                    $matchTypes[] = 'similar_name';
                    $messages[] = 'Similar name';
                }

                // Check for phone match (handling encryption)
                if (!empty($data['phone']) && !empty($candidate->phone) && $candidate->phone === $data['phone']) {
                    $matchTypes[] = 'exact_phone';
                    $riskLevel = 'critical'; // Same name + Same phone = Critical
                    $messages[] = 'Identical phone number';
                }

                // Check for meter number match
                if (!empty($data['meter_no']) && !empty($candidate->meter_no) && $candidate->meter_no === $data['meter_no']) {
                    $matchTypes[] = 'exact_meter';
                    $riskLevel = 'critical';
                    $messages[] = 'Identical meter number';
                }

                // Check for address similarity
                if (!empty($data['address']) && !empty($candidate->address) && 
                    (stripos($candidate->address, (string)$data['address']) !== false || stripos((string)$candidate->address, (string)$data['address']) !== false)) {
                    $matchTypes[] = 'similar_address';
                    $messages[] = 'Similar address';
                }

                // Finalize matches for this candidate
                if (!empty($matchTypes)) {
                    foreach ($matchTypes as $type) {
                        $duplicates->push([
                            'customer' => $candidate,
                            'match_type' => $type,
                            'risk_level' => $riskLevel,
                            'message' => $messages[0] ?? 'Potential duplicate'
                        ]);
                    }
                }
            }
        }

        // 2. Separate Phone check if name didn't catch it (Fallback)
        // ...

        // Group by customer to avoid duplicates and calculate risk
        $groupedDuplicates = $duplicates->groupBy(fn($item) => $item['customer']->id);
        
        return $groupedDuplicates->map(function ($group) {
            $customer = $group->first()['customer'];
            $matchTypes = $group->pluck('match_type')->unique()->toArray();
            
            // Determine the highest risk level in the group
            $riskLevel = 'low';
            foreach ($group as $match) {
                $level = $match['risk_level'];
                if ($level === 'critical') {
                    $riskLevel = 'critical';
                    break;
                }
                if ($level === 'high' && $riskLevel !== 'critical') {
                    $riskLevel = 'high';
                }
                if ($level === 'medium' && !in_array($riskLevel, ['high', 'critical'])) {
                    $riskLevel = 'medium';
                }
            }
            
            return [
                'customer' => $customer,
                'match_types' => $matchTypes,
                'risk_level' => $riskLevel,
                'match_count' => count($matchTypes),
                'matches' => $group->toArray()
            ];
        })->values()->toArray();
    }
    
    /**
     * Calculate overall risk level based on match types
     * (Deprecated in favor of inline logic in checkDuplicates but kept for compatibility)
     */
    private function calculateRiskLevel(Collection $matches): string
    {
        if ($matches->contains('risk_level', 'critical')) return 'critical';
        if ($matches->contains('risk_level', 'high')) return 'high';
        if ($matches->contains('risk_level', 'medium')) return 'medium';
        return 'low';
    }
    
    /**
     * Get warning message based on duplicates found
     */
    public function getWarningMessage(array $duplicates): string
    {
        $count = count($duplicates);
        
        if ($count === 0) {
            return '';
        }
        
        $criticalCount = collect($duplicates)->where('risk_level', 'critical')->count();
        $highCount = collect($duplicates)->where('risk_level', 'high')->count();
        
        if ($criticalCount > 0) {
            return "⚠️ CRITICAL: Found {$criticalCount} customer(s) with identical information. This appears to be a duplicate registration.";
        } elseif ($highCount > 0) {
            return "⚠️ WARNING: Found {$highCount} customer(s) with multiple matching fields. Please review carefully before proceeding.";
        } else {
            return "ℹ️ INFO: Found {$count} customer(s) with similar information. Please verify this is not a duplicate.";
        }
    }
    
    /**
     * Get confirmation requirement based on risk level
     */
    public function requiresConfirmation(array $duplicates): bool
    {
        return collect($duplicates)->contains(function ($duplicate) {
            return in_array($duplicate['risk_level'], ['critical', 'high']);
        });
    }
    
    /**
     * Format duplicate information for display
     */
    public function formatDuplicatesForDisplay(array $duplicates): array
    {
        return collect($duplicates)->map(function ($duplicate) {
            $customer = $duplicate['customer'];
            
            return [
                'id' => $customer->id,
                'name' => $customer->name,
                'reference_code' => $customer->reference_code,
                'meter_no' => $customer->meter_no,
                'phone' => $customer->phone,
                'address' => $customer->address,
                'risk_level' => $duplicate['risk_level'],
                'matches' => $duplicate['matches'],
                'match_count' => $duplicate['match_count']
            ];
        })->toArray();
    }
}
