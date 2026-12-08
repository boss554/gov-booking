<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateTariffRequest;
use App\Services\PricingService;
use Illuminate\Http\JsonResponse;

class TariffController extends Controller
{
    public function show(PricingService $pricing): JsonResponse
    {
        return response()->json(['data' => $pricing->grid()]);
    }

    public function update(UpdateTariffRequest $request, PricingService $pricing): JsonResponse
    {
        $changed = $pricing->update($request->validated('prices'), $request->user());

        return response()->json(['data' => $pricing->grid(), 'meta' => ['changed' => $changed]]);
    }
}
