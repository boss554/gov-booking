<?php

namespace App\Http\Requests\Admin;

use App\Enums\EntryRule;
use App\Enums\StaffRole;
use App\Models\Venue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStaffRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:6', 'max:100'],
            'role' => ['required', Rule::enum(StaffRole::class)],
            'gate_id' => ['nullable', 'integer', 'exists:gates,id'],
            'venues' => ['array'],
            'venues.*' => ['string', 'distinct', Rule::in($this->scannableSlugs())],
        ];
    }

    public function messages(): array
    {
        return ['email.unique' => 'A staff account with this e-mail already exists.'];
    }

    /** @return list<string> */
    protected function scannableSlugs(): array
    {
        return Venue::query()->where('entry_rule', '!=', EntryRule::AlwaysOpen->value)->pluck('slug')->all();
    }
}
