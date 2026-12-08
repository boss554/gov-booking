<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\AdminVisitorResource;
use App\Models\Visitor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class VisitorController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100']]);

        $visitors = Visitor::query()
            ->when($filters['search'] ?? null, function ($q, $term) {
                $like = '%'.addcslashes(trim($term), '%_\\').'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)
                    ->orWhere('mobile', 'like', $like)->orWhere('city_name', 'like', $like)
                    ->orWhereHas('country', fn ($c) => $c->where('name', 'like', $like)));
            })
            ->withCount('bookings')
            ->withSum(['bookings as lifetime_value_inr' => fn ($b) => $b->where('status', '!=', BookingStatus::Cancelled)], 'total_inr')
            ->with(['country', 'state'])
            ->latest()
            ->paginate(25)->withQueryString();

        return AdminVisitorResource::collection($visitors);
    }
}
