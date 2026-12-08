<?php

namespace App\Http\Requests\Visitor;

use App\Enums\Category;
use App\Enums\Nationality;
use App\Models\Setting;
use App\Models\Venue;
use App\Services\BookingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class QuoteRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'visit_date' => ['nullable', 'date_format:Y-m-d'],
            'venues' => ['present', 'array'],
            'venues.*' => ['string', 'distinct', Rule::in(Venue::query()->selectable()->pluck('slug'))],
            'visitors' => ['required', 'array', 'min:1', 'max:'.(int) Setting::get('max_visitors')],
            'visitors.*.category' => ['required', Rule::enum(Category::class)],
            'visitors.*.nationality' => ['required', Rule::enum(Nationality::class)],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $date = $this->input('visit_date');
            if (is_string($date) && ! $validator->errors()->has('visit_date') && $error = app(BookingService::class)->dateError($date)) {
                $validator->errors()->add('visit_date', $error);
            }
        }];
    }

    public function messages(): array
    {
        return [
            'visit_date.required' => 'Choose the day you want to visit.',
            'visit_date.date_format' => 'Choose the day you want to visit.',
            'visitors.max' => 'Bookings are limited to :max visitors. Contact us for larger groups.',
            'visitors.required' => 'Add at least one visitor.',
        ];
    }
}
