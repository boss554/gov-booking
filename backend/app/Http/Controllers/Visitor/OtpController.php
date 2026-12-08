<?php

namespace App\Http\Controllers\Visitor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Visitor\RequestOtpRequest;
use App\Http\Requests\Visitor\VerifyOtpRequest;
use App\Http\Resources\VisitorResource;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class OtpController extends Controller
{
    public function request(RequestOtpRequest $request, OtpService $otp): JsonResponse
    {
        $mobile = $request->e164();
        [, $plain] = $otp->send($mobile, $request->ip());

        return response()->json(['data' => array_filter([
            'mobile' => $mobile,
            'expires_in' => (int) config('museum.otp.ttl_seconds'),
            'resend_in' => (int) config('museum.otp.resend_seconds'),
            'dev_code' => config('museum.otp.expose_in_response') ? $plain : null,
        ], fn ($v) => $v !== null)]);
    }

    public function verify(VerifyOtpRequest $request, OtpService $otp): JsonResponse
    {
        $visitor = $otp->verify($request->validated('mobile'), $request->validated('code'));
        $isNew = $visitor->wasRecentlyCreated;

        $token = $visitor->createToken('visitor', ['visitor'], now()->addDays((int) config('museum.tokens.visitor_days')));

        return response()->json(['data' => [
            'token' => $token->plainTextToken,
            'visitor' => new VisitorResource($visitor->load(['country', 'state'])),
            'is_new' => $isNew,
        ]]);
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
