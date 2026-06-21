<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

class ReceiptController extends Controller
{
    public function show()
    {
        return response()->json([
            'message' => 'This endpoint is no longer available.',
        ], Response::HTTP_GONE);
    }
}
