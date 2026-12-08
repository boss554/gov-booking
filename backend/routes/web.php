<?php

use Illuminate\Support\Facades\Route;

// The backend is API-only; the website is served by the Nuxt frontend.
Route::get('/', fn () => response()->json([
    'name' => config('app.name'),
    'api' => url('/api/v1'),
]));
