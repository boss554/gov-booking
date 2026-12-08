<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreStaffRequest;
use App\Http\Requests\Admin\UpdateStaffRequest;
use App\Http\Resources\StaffUserResource;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class StaffController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return StaffUserResource::collection(
            User::query()->with(['venues', 'gate'])->orderByRaw("role = 'superadmin'")->orderBy('name')->get()
        );
    }

    public function store(StoreStaffRequest $request): JsonResponse
    {
        $user = DB::transaction(function () use ($request) {
            $user = User::create([
                ...$request->safe()->only(['name', 'password', 'role', 'gate_id']),
                'email' => strtolower($request->validated('email')),
                'is_active' => true,
            ]);
            $user->venues()->sync(Venue::query()->whereIn('slug', $request->validated('venues', []))->pluck('id'));

            return $user;
        });

        return (new StaffUserResource($user->load(['venues', 'gate'])))->response()->setStatusCode(201);
    }

    public function update(UpdateStaffRequest $request, User $user): StaffUserResource
    {
        $data = $request->validated();

        if ($request->user()->is($user) && (isset($data['role']) && $data['role'] !== $user->role->value || ($data['is_active'] ?? true) === false)) {
            throw new ApiException('CANNOT_MODIFY_SELF', 'You cannot change your own role or deactivate yourself.', 409);
        }

        DB::transaction(function () use ($user, $data) {
            $fields = collect($data)->only(['name', 'role', 'is_active', 'gate_id'])->all();
            if (isset($data['email'])) {
                $fields['email'] = strtolower($data['email']);
            }
            if (! empty($data['password'])) {
                $fields['password'] = $data['password'];
            }

            $roleChanged = isset($fields['role']) && $fields['role'] !== $user->role->value;
            $user->update($fields);

            if (array_key_exists('venues', $data)) {
                $user->venues()->sync(Venue::query()->whereIn('slug', $data['venues'])->pluck('id'));
            }

            // Sign the account out everywhere when access changes.
            if ($roleChanged || ($fields['is_active'] ?? true) === false || isset($fields['password'])) {
                $user->tokens()->delete();
            }
        });

        return new StaffUserResource($user->refresh()->load(['venues', 'gate']));
    }

    public function destroy(Request $request, User $user): Response
    {
        if ($request->user()->is($user)) {
            throw new ApiException('CANNOT_MODIFY_SELF', 'You cannot remove your own account.', 409);
        }

        $user->tokens()->delete();
        $user->delete();

        return response()->noContent();
    }
}
