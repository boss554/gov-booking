<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\PricingService;
use Illuminate\Http\JsonResponse;

class TariffController extends Controller
{
    public function index(PricingService $pricing): JsonResponse
    {
        $grid = $pricing->grid();
        unset($grid['updated_by']);

        return response()->json(['data' => $grid]);
    }
}
