<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveFaqRequest;
use App\Models\Faq;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/** Super admin: the questions on the Plan your visit page. */
class FaqController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => Faq::query()->orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function store(SaveFaqRequest $request): JsonResponse
    {
        $faq = Faq::create([...$request->validated(), 'sort_order' => $request->validated('sort_order') ?? (int) Faq::max('sort_order') + 1]);

        return response()->json(['data' => $faq], 201);
    }

    public function update(SaveFaqRequest $request, Faq $faq): JsonResponse
    {
        $faq->update(array_filter($request->validated(), fn ($v) => $v !== null));

        return response()->json(['data' => $faq]);
    }

    public function destroy(Faq $faq): Response
    {
        $faq->delete();

        return response()->noContent();
    }
}
