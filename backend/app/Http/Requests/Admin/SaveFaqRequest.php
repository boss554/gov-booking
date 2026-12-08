<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SaveFaqRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'question' => ['required', 'string', 'min:5', 'max:200'],
            'answer' => ['required', 'string', 'min:5', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'between:0,1000'],
            'is_published' => ['required', 'boolean'],
        ];
    }
}
