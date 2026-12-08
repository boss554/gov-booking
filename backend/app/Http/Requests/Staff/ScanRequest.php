<?php

namespace App\Http\Requests\Staff;

use App\Enums\ScanDirection;
use App\Exceptions\ApiException;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ScanRequest extends FormRequest
{
    private ?Venue $venueModel = null;

    public function authorize(): bool
    {
        /** @var User $user */
        $user = $this->user();

        return $user->allowedVenues()->contains('slug', $this->input('venue'));
    }

    protected function failedAuthorization(): void
    {
        throw new ApiException('GATE_NOT_ALLOWED', 'This account cannot scan at that venue.', 403);
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:40'],
            'venue' => ['required', 'string'],
            'room' => ['nullable', 'integer', 'min:1', 'max:99'],
            'direction' => ['required', Rule::enum(ScanDirection::class)],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $venue = $this->venue();
            if ($venue?->hasRooms()) {
                $room = $this->input('room');
                if (! $room || ! $venue->rooms()->where('number', $room)->exists()) {
                    $validator->errors()->add('room', 'Choose the room you are scanning at.');
                }
            }
        }];
    }

    public function venue(): ?Venue
    {
        return $this->venueModel ??= Venue::query()->where('slug', $this->input('venue'))->first();
    }
}
