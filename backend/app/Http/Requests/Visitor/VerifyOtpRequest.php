<?php

namespace App\Http\Requests\Visitor;

use Illuminate\Foundation\Http\FormRequest;

class VerifyOtpRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'mobile' => ['required', 'string', 'regex:/^\+\d{7,18}$/'],
            'code' => ['required', 'digits:6'],
        ];
    }

    public function messages(): array
    {
        return ['code.digits' => 'Enter the 6-digit code.', 'code.required' => 'Enter the 6-digit code.'];
    }
}
