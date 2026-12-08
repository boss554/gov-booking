<?php

namespace App\Http\Controllers\Staff;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\LoginRequest;
use App\Http\Resources\StaffUserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::query()->where('email', strtolower($request->validated('email')))->first();

        // Same answer for unknown e-mail, wrong password and inactive account.
        if (! $user || ! $user->is_active || ! Hash::check($request->validated('password'), $user->password)) {
            throw new ApiException('INVALID_CREDENTIALS', 'Incorrect e-mail or password');
        }

        $user->update(['last_login_at' => now()]);
        $token = $user->createToken('staff', ['staff:'.$user->role->value], now()->addHours((int) config('museum.tokens.staff_hours')));

        return response()->json(['data' => [
            'token' => $token->plainTextToken,
            'user' => (new StaffUserResource($user->load(['venues', 'gate'])))->resolve($request),
            'home' => $user->role->home(),
        ]]);
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    /** Profile plus the venues and rooms this account may scan. */
    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user()->load(['venues', 'gate']);

        return response()->json(['data' => array_merge((new StaffUserResource($user))->resolve($request), [
            'scan_venues' => $user->allowedVenues()->map(fn ($v) => [
                'slug' => $v->slug,
                'name' => $v->name,
                'entry_rule' => $v->entry_rule->value,
                'rooms' => $v->rooms->pluck('number')->values(),
            ])->values(),
        ])]);
    }
}
