<?php

namespace App\Http\Requests\Visitor;

use App\Models\Country;
use App\Models\State;
use Illuminate\Validation\Validator;

class StoreBookingRequest extends QuoteRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'visit_date' => ['required', 'date_format:Y-m-d'],
            'visitors.*.name' => ['required', 'string', 'min:2', 'max:120'],
            'contact' => ['required', 'array'],
            'contact.name' => ['required', 'string', 'min:2', 'max:120'],
            'contact.email' => ['required', 'email:rfc', 'max:190'],
            'contact.country_id' => ['required', 'integer', 'exists:countries,id'],
            'contact.state_id' => ['nullable', 'integer', 'exists:states,id'],
            'contact.city_name' => ['required', 'string', 'min:2', 'max:120'],
        ]);
    }

    public function after(): array
    {
        return array_merge(parent::after(), [function (Validator $validator) {
            $countryId = $this->input('contact.country_id');
            $stateId = $this->input('contact.state_id');

            if (! $countryId || $validator->errors()->has('contact.country_id')) {
                return;
            }

            $hasStates = State::query()->where('country_id', $countryId)->exists();

            if ($hasStates && ! $stateId) {
                $validator->errors()->add('contact.state_id', 'Enter your state or region.');
            } elseif ($stateId && ! State::query()->whereKey($stateId)->where('country_id', $countryId)->exists()) {
                $validator->errors()->add('contact.state_id', 'Choose a state in '.Country::find($countryId)?->name.'.');
            }
        }]);
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'visitors.*.name.required' => "Enter the visitor's full name.",
            'visitors.*.name.min' => "Enter the visitor's full name.",
            'contact.name.required' => 'Enter your full name.',
            'contact.email.required' => 'Enter your e-mail address.',
            'contact.email.email' => 'Enter a valid e-mail address.',
            'contact.country_id.required' => 'Choose your country.',
            'contact.city_name.required' => 'Enter your city.',
            'contact.city_name.min' => 'Enter your city.',
        ]);
    }
}
