<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $siteName = 'KursusKu';
        $courses = Course::query()
            ->withCount(['enrollments as registered_count' => fn ($query) => $query->where('status', 'registered')])
            ->latest()
            ->take(3)
            ->get();
        $featured = $courses;

        return view('home', compact('siteName', 'courses', 'featured'));
    }
}
