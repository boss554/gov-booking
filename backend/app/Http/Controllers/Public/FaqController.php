<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use Illuminate\Http\JsonResponse;

class FaqController extends Controller
{
    public function index(): JsonResponse
    {
        $faqs = Faq::query()->where('is_published', true)->orderBy('sort_order')->orderBy('id')->get(['id', 'question', 'answer']);

        return response()->json(['data' => $faqs]);
    }
}
