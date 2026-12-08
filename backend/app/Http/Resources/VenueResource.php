<?php

namespace App\Http\Resources;

use App\Models\User;
use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Venue */
class VenueResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $prices = $this->relationLoaded('tariffs') ? $this->tariffs : collect();
        $adult = fn (string $nationality) => $prices->first(fn ($t) => $t->category->value === 'adult' && $t->nationality->value === $nationality)?->price_inr;

        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'short_name' => $this->short_name,
            'icon' => $this->icon,
            'theme' => $this->theme,
            'sort_order' => $this->sort_order,
            'daily_capacity' => $this->when($request->user() instanceof User, $this->daily_capacity),
            'subtitle' => $this->subtitle,
            'description' => $this->description,
            'duration_minutes' => $this->duration_minutes,
            'entry_rule' => $this->entry_rule->value,
            'is_included' => $this->is_included,
            'is_bookable' => $this->is_bookable,
            'highlights' => $this->whenLoaded('highlights', fn () => $this->highlights->pluck('text')),
            'rooms' => $this->whenLoaded('rooms', fn () => $this->rooms->map(fn ($r) => ['number' => $r->number, 'name' => $r->name])),
            'prices' => $this->when($request->user() instanceof User && $this->relationLoaded('tariffs'), fn () => $prices
                ->groupBy(fn ($t) => $t->nationality->value)
                ->map(fn ($group) => $group->mapWithKeys(fn ($t) => [$t->category->value => $t->price_inr]))),
            'from_price_inr' => $this->whenLoaded('tariffs', fn () => ['indian' => $adult('indian'), 'foreign' => $adult('foreign')]),
        ];
    }
}
