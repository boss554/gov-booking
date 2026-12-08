<?php

namespace App\Http\Requests\Admin;

use App\Enums\StaffRole;
use Illuminate\Validation\Rule;

class UpdateStaffRequest extends StoreStaffRequest
{
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:120'],
            'email' => ['sometimes', 'required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($this->route('user'))],
            'password' => ['sometimes', 'nullable', 'string', 'min:6', 'max:100'],
            'role' => ['sometimes', 'required', Rule::enum(StaffRole::class)],
            'gate_id' => ['sometimes', 'nullable', 'integer', 'exists:gates,id'],
            'venues' => ['sometimes', 'array'],
            'venues.*' => ['string', 'distinct', Rule::in($this->scannableSlugs())],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
