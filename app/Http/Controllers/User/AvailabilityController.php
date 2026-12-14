<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AvailabilityController extends Controller
{
    public function index(Request $request)
    {
        $availability = $request->user()->listings()
            ->with('skill')
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->paginate(30)
            ->withQueryString();
        $slots = $availability->getCollection()
            ->groupBy('day_of_week');

        return view('dashboard.availability', compact('availability', 'slots'));
    }
}
