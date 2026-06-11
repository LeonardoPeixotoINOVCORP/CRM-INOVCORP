<?php

namespace App\Http\Controllers;

use App\Models\Deal;
use App\Models\Entity;
use App\Models\Person;
use App\Models\Activity;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        return Inertia::render('Dashboard', [
            'stats' => [
                'entities'          => Entity::count(),
                'people'            => Person::count(),
                'deals_open'        => Deal::whereHas('stage', fn($q) => $q->where('is_won', false)->where('is_lost', false))->count(),
                'deals_won'         => Deal::whereHas('stage', fn($q) => $q->where('is_won', true))->count(),
                'activities_today'  => Activity::whereDate('due_at', today())->where('status', 'pending')->count(),
                'pipeline_value'    => Deal::whereHas('stage', fn($q) => $q->where('is_won', false)->where('is_lost', false))->sum('value'),
            ],
        ]);
    }
}