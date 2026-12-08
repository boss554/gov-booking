<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ScanResult;
use App\Http\Controllers\Controller;
use App\Http\Resources\ScanEventResource;
use App\Models\ScanEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class ScanLogController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'venue' => ['nullable', 'string', 'exists:venues,slug'],
            'result' => ['nullable', Rule::enum(ScanResult::class)],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $scans = ScanEvent::query()
            ->when($filters['venue'] ?? null, fn ($q, $slug) => $q->whereHas('venue', fn ($v) => $v->where('slug', $slug)))
            ->when($filters['result'] ?? null, fn ($q, $result) => $q->where('result', $result))
            ->when($filters['date'] ?? null, fn ($q, $date) => $q->whereDate('created_at', $date))
            ->with(ScanEventResource::RELATIONS)
            ->latest('id')
            ->paginate(25)->withQueryString();

        $page = collect($scans->items());

        return ScanEventResource::collection($scans)->additional(['summary' => [
            'on_page' => $page->count(),
            'allowed' => $page->where('result', ScanResult::Allowed)->count(),
            'denied' => $page->where('result', ScanResult::Denied)->count(),
        ]]);
    }
}
