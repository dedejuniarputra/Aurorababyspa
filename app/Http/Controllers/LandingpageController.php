<?php

namespace App\Http\Controllers;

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
        ]);
    }
}

