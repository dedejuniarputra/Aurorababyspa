<?php

namespace App\Http\Controllers;

use App\Models\BookingSchedule;
use App\Models\Treatment;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LandingpageController extends Controller
{
    /**
     * Display the public landing page.
     */
    public function __invoke(Request $request): Response
    {
        return Inertia::render('Landingpage', [
            'dashboardUrl' => $request->user()?->dashboardUrl(),
            'treatments' => Treatment::activeCatalog(),
            'bookingRangeLabel' => BookingSchedule::current()->rangeLabel(),
        ]);
    }
}

