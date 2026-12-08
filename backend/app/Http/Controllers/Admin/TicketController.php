<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\TicketSummaryResource;
use App\Models\Ticket;
use App\Support\Museum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', Rule::enum(TicketStatus::class)],
            'venue' => ['nullable', 'string', 'exists:venues,slug'],
        ]);

        $tickets = Ticket::query()
            ->when($filters['search'] ?? null, function ($q, $term) {
                $like = '%'.addcslashes(trim($term), '%_\\').'%';
                $code = Museum::normaliseCode($term);
                $q->where(fn ($w) => $w->where('holder_name', 'like', $like)->orWhere('short_ref', 'like', $like)
                    ->when($code !== '', fn ($w2) => $w2->orWhere('code', 'like', '%'.$code.'%')));
            })
            ->when($filters['date'] ?? null, fn ($q, $date) => $q->whereDate('visit_date', $date))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['venue'] ?? null, fn ($q, $slug) => $q->whereHas('entitlements.venue', fn ($v) => $v->where('slug', $slug)))
            ->with('entitlements.venue.rooms')
            ->latest('id')
            ->paginate(25)->withQueryString();

        return TicketSummaryResource::collection($tickets);
    }
}
