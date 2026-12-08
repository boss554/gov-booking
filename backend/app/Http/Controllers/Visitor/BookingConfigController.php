<?php

namespace App\Http\Controllers\Visitor;

use App\Http\Controllers\Controller;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;

class BookingConfigController extends Controller
{
    public function show(BookingService $bookings): JsonResponse
    {
        return response()->json(['data' => $bookings->config()]);
    }
}
