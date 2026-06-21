<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CustomerDuplicateService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CustomerDuplicateController extends Controller
{
    public function __construct(
        private readonly CustomerDuplicateService $duplicateService
    ) {}

    /**
     * Check for potential duplicate customers
     */
    public function check(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:255',
            'exclude_id' => 'nullable|integer'
        ]);

        $duplicates = $this->duplicateService->checkDuplicates(
            $data,
            $data['exclude_id'] ?? null
        );

        return response()->json([
            'duplicates' => $this->duplicateService->formatDuplicatesForDisplay($duplicates),
            'warning_message' => $this->duplicateService->getWarningMessage($duplicates),
            'requires_confirmation' => $this->duplicateService->requiresConfirmation($duplicates),
            'count' => count($duplicates)
        ]);
    }
}
