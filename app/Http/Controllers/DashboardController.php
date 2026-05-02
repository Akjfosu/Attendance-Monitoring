<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function adminDashboard()
    {
        return view('admin.dashboard'); // Make sure this matches the correct path
    }

    
    public function instructorDashboard()
    {
        return view('instructors.dashboard');
    }
}
