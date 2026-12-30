<?php

namespace App\Controllers;

class DashboardController extends Controller
{
    public function index(): string
    {
        return view('pages.dashboard', ['user' => auth()->user()]);
    }
}
