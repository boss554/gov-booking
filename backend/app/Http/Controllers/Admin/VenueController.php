<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Category;
use App\Enums\EntitlementState;
use App\Enums\Nationality;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveVenueRequest;
use App\Http\Resources\VenueResource;
use App\Models\TicketEntitlement;
use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Super admin: add and edit the places visitors can book. */
class VenueController extends Controller
{
    private const RELATIONS = ['highlights', 'rooms', 'tariffs'];

    public function index(): AnonymousResourceCollection
    {
        return VenueResource::collection(Venue::query()->with(self::RELATIONS)->orderBy('sort_order')->get());
    }

    public function store(SaveVenueRequest $request): VenueResource
    {
        $data = $request->validated();

        $venue = DB::transaction(function () use ($data, $request) {
            $venue = Venue::create([
                ...collect($data)->only(['name', 'short_name', 'subtitle', 'description', 'duration_minutes', 'icon', 'theme', 'is_bookable', 'daily_capacity', 'entry_rule'])->all(),
                'slug' => $this->uniqueSlug($data['short_name']),
                'is_included' => false,
                'sort_order' => (int) Venue::max('sort_order') + 1,
            ]);

            $this->syncHighlights($venue, $data['highlights'] ?? []);
            $this->syncRooms($venue, $data['rooms'] ?? []);
            $this->syncPrices($venue, $data['prices'], $request->user()->id);

            return $venue;
        });

        return new VenueResource($venue->load(self::RELATIONS));
    }

    public function update(SaveVenueRequest $request, Venue $venue): VenueResource
    {
        $data = $request->validated();

        DB::transaction(function () use ($venue, $data, $request) {
            $fields = collect($data)->only(['name', 'short_name', 'subtitle', 'description', 'duration_minutes', 'icon', 'theme', 'daily_capacity'])->all();
            if (! $venue->is_included) {
                $fields['is_bookable'] = $data['is_bookable'];
            }
            $venue->update($fields);

            $this->syncHighlights($venue, $data['highlights'] ?? []);
            if ($venue->hasRooms()) {
                $this->syncRooms($venue, $data['rooms']);
            }
            if (isset($data['prices'])) {
                $this->syncPrices($venue, $data['prices'], $request->user()->id);
            }
        });

        return new VenueResource($venue->refresh()->load(self::RELATIONS));
    }

    public function destroy(Venue $venue): Response
    {
        if ($venue->is_included) {
            throw new ApiException('VENUE_REQUIRED', 'The garden pass is part of every booking and cannot be removed.', 409);
        }
        if ($venue->bookingVenues()->exists()) {
            throw new ApiException('VENUE_IN_USE', 'This venue already has bookings. Switch "Bookable" off instead of deleting it.', 409);
        }

        $venue->delete();

        return response()->noContent();
    }

    public function reorder(Request $request): AnonymousResourceCollection
    {
        $slugs = $request->validate(['slugs' => ['required', 'array'], 'slugs.*' => ['string', 'exists:venues,slug']])['slugs'];

        DB::transaction(function () use ($slugs) {
            Venue::query()->where('is_included', true)->update(['sort_order' => 0]);
            foreach (array_values($slugs) as $i => $slug) {
                Venue::query()->where('slug', $slug)->where('is_included', false)->update(['sort_order' => $i + 1]);
            }
        });

        return $this->index();
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name, '') ?: 'venue';
        $slug = $base;
        for ($i = 2; Venue::query()->where('slug', $slug)->exists(); $i++) {
            $slug = $base.$i;
        }

        return mb_substr($slug, 0, 30);
    }

    /** @param list<string> $lines */
    private function syncHighlights(Venue $venue, array $lines): void
    {
        $venue->highlights()->delete();
        foreach (array_values($lines) as $i => $text) {
            $venue->highlights()->create(['text' => $text, 'sort_order' => $i]);
        }
    }

    /**
     * Room names can always change. Adding or removing rooms is blocked once tickets have used this venue,
     * because chamber progress on existing tickets depends on the room count.
     *
     * @param  list<string>  $names
     */
    private function syncRooms(Venue $venue, array $names): void
    {
        $names = array_values($names);
        $current = $venue->rooms()->count();

        if ($current && count($names) !== $current && TicketEntitlement::query()->where('venue_id', $venue->id)
            ->where(fn ($q) => $q->where('state', '!=', EntitlementState::Pending)->orWhere('rooms_completed', '>', 0))->exists()) {
            throw new ApiException('ROOMS_LOCKED', 'Visitors have already entered these rooms, so the number of rooms can no longer change. You can still rename them.', 409);
        }

        foreach ($names as $i => $name) {
            $venue->rooms()->updateOrCreate(['number' => $i + 1], ['name' => $name]);
        }
        $venue->rooms()->where('number', '>', count($names))->delete();
    }

    /** @param array<string, array<string, int>> $prices */
    private function syncPrices(Venue $venue, array $prices, int $userId): void
    {
        foreach (Nationality::cases() as $nationality) {
            foreach (Category::cases() as $category) {
                if (! isset($prices[$nationality->value][$category->value])) {
                    continue;
                }
                $venue->tariffs()->updateOrCreate(
                    ['category' => $category->value, 'nationality' => $nationality->value],
                    ['price_inr' => (int) $prices[$nationality->value][$category->value], 'updated_by' => $userId],
                );
            }
        }
    }
}
