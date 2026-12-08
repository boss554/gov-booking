<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ExpiryService;
use Illuminate\Http\JsonResponse;

class ExpirySweepController extends Controller
{
    public function __invoke(ExpiryService $expiry): JsonResponse
    {
        return response()->json(['data' => $expiry->run()]);
    }
}
