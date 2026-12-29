<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\Plans;
use App\Support\Seo\PublicContent;
use Inertia\Inertia;
use Inertia\Response;

class WelcomeController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Welcome', [
            'appsAvailable' => Setting::appsAvailable(),
            'signupsOpen' => Setting::signupsOpen(),
            'catalog' => PublicContent::catalog(),
            'plans' => Plans::all(),
        ]);
    }
}
