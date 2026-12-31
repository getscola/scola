<?php

namespace App\Http\Controllers;

use App\Queries\Dashboard\DashboardQuery;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardQuery $query): Response
    {
        return Inertia::render('dashboard', $query->forUser($request->user()));
    }
}
