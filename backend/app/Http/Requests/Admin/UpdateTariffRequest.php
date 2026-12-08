<?php

namespace App\Http\Requests\Admin;

use App\Enums\Category;
use App\Enums\Nationality;
use App\Models\Venue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateTariffRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'prices' => ['required', 'array', 'min:1', 'max:'.(Venue::count() * 6)],
            'prices.*.venue' => ['required', Rule::in(Venue::query()->pluck('slug'))],
            'prices.*.category' => ['required', Rule::enum(Category::class)],
            'prices.*.nationality' => ['required', Rule::enum(Nationality::class)],
            'prices.*.price_inr' => ['required', 'integer', 'min:0', 'max:100000'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $keys = collect($this->input('prices', []))->map(fn ($p) => ($p['venue'] ?? '').'|'.($p['category'] ?? '').'|'.($p['nationality'] ?? ''));
            if ($keys->count() !== $keys->unique()->count()) {
                $validator->errors()->add('prices', 'Each price may appear only once.');
            }
        }];
    }
}
