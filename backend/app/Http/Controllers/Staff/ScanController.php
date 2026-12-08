<?php

namespace App\Http\Controllers\Staff;

use App\Enums\ScanDirection;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\ScanRequest;
use App\Http\Resources\ScanDecisionResource;
use App\Services\ScanDecisionService;

class ScanController extends Controller
{
    public function store(ScanRequest $request, ScanDecisionService $scanner): ScanDecisionResource
    {
        $decision = $scanner->decide(
            $request->user(),
            $request->validated('code'),
            $request->venue(),
            $request->validated('room') !== null ? (int) $request->validated('room') : null,
            ScanDirection::from($request->validated('direction')),
        );

        return new ScanDecisionResource($decision);
    }
}
