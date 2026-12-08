<?php

namespace App\Http\Controllers\Visitor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Visitor\QuoteRequest;
use App\Services\PricingService;
use Illuminate\Http\JsonResponse;

class QuoteController extends Controller
{
    public function store(QuoteRequest $request, PricingService $pricing): JsonResponse
    {
        $quote = $pricing->quote($request->validated('venues', []), $request->validated('visitors'));

        return response()->json(['data' => $quote->toArray()]);
    }
}
