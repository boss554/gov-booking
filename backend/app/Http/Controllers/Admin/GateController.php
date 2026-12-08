<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveGateRequest;
use App\Models\Gate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/** Super admin: physical gates shown in the scanner header and the scan log. */
class GateController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => Gate::query()->withCount(['users', 'scanEvents'])->orderBy('code')->get()]);
    }

    public function store(SaveGateRequest $request): JsonResponse
    {
        return response()->json(['data' => Gate::create($request->validated())], 201);
    }

    public function update(SaveGateRequest $request, Gate $gate): JsonResponse
    {
        $gate->update($request->validated());

        return response()->json(['data' => $gate]);
    }

    /** Staff and past scans keep working; their gate is simply cleared. */
    public function destroy(Gate $gate): Response
    {
        $gate->delete();

        return response()->noContent();
    }
}
