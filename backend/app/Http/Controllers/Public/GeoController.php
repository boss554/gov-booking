<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\State;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GeoController extends Controller
{
    public function countries(Request $request): JsonResponse
    {
        $data = $request->validate(['search' => ['nullable', 'string', 'max:50']]);

        $countries = Country::query()
            ->when($data['search'] ?? null, fn ($q, $s) => $q->where('name', 'like', addcslashes($s, '%_\\').'%'))
            ->orderByRaw("iso2 = 'IN' desc")->orderBy('name')
            ->get(['id', 'name', 'iso2', 'dial_code']);

        return response()->json(['data' => $countries]);
    }

    public function states(Request $request): JsonResponse
    {
        $data = $request->validate([
            'country_id' => ['required', 'integer', 'exists:countries,id'],
            'search' => ['nullable', 'string', 'max:50'],
        ]);

        $states = State::query()->where('country_id', $data['country_id'])
            ->when($data['search'] ?? null, fn ($q, $s) => $q->where('name', 'like', '%'.addcslashes($s, '%_\\').'%'))
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json(['data' => $states]);
    }
}
