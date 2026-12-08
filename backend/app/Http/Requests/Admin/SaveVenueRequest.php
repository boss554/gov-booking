<?php

namespace App\Http\Requests\Admin;

use App\Models\Venue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Create or edit a bookable venue from Admin → Venues. */
class SaveVenueRequest extends FormRequest
{
    public function rules(): array
    {
        $creating = $this->isMethod('post');
        /** @var Venue|null $venue */
        $venue = $this->route('venue');
        $rooms = $creating ? $this->input('entry_rule') === 'rooms' : $venue?->hasRooms();

        return [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'short_name' => ['required', 'string', 'min:2', 'max:40'],
            'subtitle' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:1000'],
            'duration_minutes' => ['nullable', 'integer', 'between:1,600'],
            'icon' => ['required', Rule::in(Venue::ICONS)],
            'theme' => ['required', Rule::in(Venue::THEMES)],
            'is_bookable' => ['required', 'boolean'],
            'daily_capacity' => ['nullable', 'integer', 'between:1,100000'],
            'entry_rule' => [$creating ? 'required' : 'prohibited', Rule::in(['single', 'rooms'])],
            'highlights' => ['array', 'max:12'],
            'highlights.*' => ['required', 'string', 'max:200'],
            'rooms' => [$rooms ? 'required' : 'prohibited', 'array', 'min:1', 'max:20'],
            'rooms.*' => ['required', 'string', 'max:120'],
            'prices' => [$creating ? 'required' : 'sometimes', 'array'],
            'prices.indian.adult' => [$creating ? 'required' : 'sometimes', 'integer', 'between:0,100000'],
            'prices.indian.child' => [$creating ? 'required' : 'sometimes', 'integer', 'between:0,100000'],
            'prices.indian.senior' => [$creating ? 'required' : 'sometimes', 'integer', 'between:0,100000'],
            'prices.foreign.adult' => [$creating ? 'required' : 'sometimes', 'integer', 'between:0,100000'],
            'prices.foreign.child' => [$creating ? 'required' : 'sometimes', 'integer', 'between:0,100000'],
            'prices.foreign.senior' => [$creating ? 'required' : 'sometimes', 'integer', 'between:0,100000'],
        ];
    }

    public function messages(): array
    {
        return [
            'rooms.required' => 'Add at least one room.',
            'rooms.*.required' => 'Give every room a name.',
            'highlights.*.required' => 'Remove empty highlight lines.',
            'prices.*.*.required' => 'Enter every price (0 is allowed).',
        ];
    }
}
