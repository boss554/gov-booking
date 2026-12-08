<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Models\Setting;
use App\Models\Venue;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class SettingController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(['data' => $this->payload()]);
    }

    public function update(UpdateSettingsRequest $request): JsonResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            Setting::put([
                ...$data['identity'],
                ...$data['hours'],
                ...$data['rules'],
                'closing_weekday' => $data['hours']['closing_weekday'] ?? null,
            ]);

            foreach ($data['venues'] ?? [] as $row) {
                Venue::query()->where('slug', $row['slug'])->update([
                    'is_bookable' => $row['is_bookable'],
                    'daily_capacity' => $row['daily_capacity'] ?? null,
                ]);
            }
        });

        return response()->json(['data' => $this->payload()]);
    }

    private function payload(): array
    {
        $s = Setting::allValues();

        return [
            'identity' => collect($s)->only(['museum_name', 'support_email', 'support_phone', 'address', 'directions']),
            'hours' => collect($s)->only(['opens_at', 'closes_at', 'closing_weekday']),
            'rules' => collect($s)->only(['advance_days', 'max_visitors', 'same_day_cutoff']),
            'venues' => Venue::query()->selectable()->orderBy('sort_order')->get()
                ->map(fn (Venue $v) => ['slug' => $v->slug, 'name' => $v->name, 'is_bookable' => $v->is_bookable, 'daily_capacity' => $v->daily_capacity]),
        ];
    }
}
