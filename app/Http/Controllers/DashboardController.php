<?php

namespace App\Http\Controllers;

class DashboardController extends Controller
{
    public function index()
    {
        $recentActivity = auth()->user()
            ->notifications()
            ->latest()
            ->take(5)
            ->get();

        return view('ui.dashboard', compact('recentActivity'));
    }
}