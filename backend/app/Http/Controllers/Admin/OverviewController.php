<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingSummaryResource;
use App\Http\Resources\ScanEventResource;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OverviewController extends Controller
{
    public function show(Request $request, DashboardService $dashboard): JsonResponse
    {
        $data = $dashboard->overview();
        $data['latest_bookings'] = BookingSummaryResource::collection($data['latest_bookings'])->resolve($request);
        $data['latest_scans'] = ScanEventResource::collection($data['latest_scans'])->resolve($request);

        return response()->json(['data' => $data]);
    }
}
