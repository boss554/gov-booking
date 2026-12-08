<?php

namespace App\Http\Requests\Admin;

use App\Models\Venue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSettingsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'identity.museum_name' => ['required', 'string', 'max:120'],
            'identity.support_email' => ['required', 'email', 'max:190'],
            'identity.support_phone' => ['required', 'string', 'max:30'],
            'identity.address' => ['nullable', 'string', 'max:255'],
            'identity.directions' => ['nullable', 'string', 'max:500'],
            'hours.opens_at' => ['required', 'date_format:H:i'],
            'hours.closes_at' => ['required', 'date_format:H:i', 'after:hours.opens_at'],
            'hours.closing_weekday' => ['nullable', 'integer', 'between:1,7'],
            'rules.advance_days' => ['required', 'integer', 'between:1,365'],
            'rules.max_visitors' => ['required', 'integer', 'between:1,50'],
            'rules.same_day_cutoff' => ['required', 'date_format:H:i'],
            'venues' => ['array'],
            'venues.*.slug' => ['required', Rule::in(Venue::query()->selectable()->pluck('slug'))],
            'venues.*.is_bookable' => ['required', 'boolean'],
            'venues.*.daily_capacity' => ['nullable', 'integer', 'between:1,100000'],
        ];
    }

    public function messages(): array
    {
        return ['hours.closes_at.after' => 'Closing time must be after opening time.'];
    }
}
