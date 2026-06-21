<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MiniAppController extends Controller
{
    public function lookup(Request $request)
    {
        return response()->json([
            'message' => 'This endpoint is no longer available.',
        ], Response::HTTP_GONE);
    }

    public function initiate(Request $request)
    {
        return response()->json([
            'message' => 'This endpoint is no longer available.',
        ], Response::HTTP_GONE);
    }

    public function status(Request $request)
    {
        return response()->json([
            'message' => 'This endpoint is no longer available.',
        ], Response::HTTP_GONE);
    }
}
