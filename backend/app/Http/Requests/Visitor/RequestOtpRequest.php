<?php

namespace App\Http\Requests\Visitor;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class RequestOtpRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'country_code' => ['required', 'string', 'regex:/^\+\d{1,4}$/', 'exists:countries,dial_code'],
            'mobile' => ['required', 'string', 'regex:/^\d{6,14}$/'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($this->input('country_code') === '+91' && ! preg_match('/^[6-9]\d{9}$/', (string) $this->input('mobile'))) {
                $validator->errors()->add('mobile', 'Enter a valid 10-digit mobile number.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'mobile.required' => 'Enter your mobile number.',
            'mobile.regex' => 'Enter a valid mobile number.',
            'country_code.exists' => 'Choose a country code.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['mobile' => preg_replace('/\D/', '', (string) $this->input('mobile'))]);
    }

    /** +919876500001 */
    public function e164(): string
    {
        return $this->validated('country_code').$this->validated('mobile');
    }
}
