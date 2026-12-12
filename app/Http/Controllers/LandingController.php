<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Club;
use Illuminate\View\View;

class LandingController extends Controller
{
    /**
     * Display the public event landing page with active database activities and clubs.
     */
    public function index(): View
    {
        $activities = Activity::query()
            ->active()
            ->orderBy('id')
            ->get();

        $clubs = Club::query()
            ->active()
            ->orderBy('id')
            ->get();

        return view('landing', [
            'activities' => $activities,
            'clubs' => $clubs,
        ]);
    }
}
