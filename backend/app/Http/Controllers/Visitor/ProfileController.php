<?php

namespace App\Http\Controllers\Visitor;

use App\Http\Controllers\Controller;
use App\Http\Resources\VisitorResource;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request): VisitorResource
    {
        return new VisitorResource($request->user()->load(['country', 'state']));
    }
}
