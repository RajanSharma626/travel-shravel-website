<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Tour;
use App\Models\Hotel;
use App\Models\Activity;
use App\Models\Car;
use App\Models\Testimonial;

class HomeController extends Controller
{
    public function index()
    {
        $showcaseTours = Tour::where('is_active', true)
            ->orderByDesc('is_featured')
            ->latest()
            ->take(8)
            ->get();

        $featuredTours = Tour::where('is_featured', true)->paginate(6, ['*'], 'tour_page');
        $featuredHotels = Hotel::where('is_featured', true)->paginate(6, ['*'], 'hotel_page');
        $featuredActivities = Activity::where('is_featured', true)->paginate(6, ['*'], 'activity_page');
        $featuredCars = Car::where('is_featured', true)->paginate(6, ['*'], 'car_page');
        $testimonials = Testimonial::where('is_active', true)->orderBy('order', 'asc')->get();

        return view('welcome', compact(
            'showcaseTours',
            'featuredTours',
            'featuredHotels',
            'featuredActivities',
            'featuredCars',
            'testimonials'
        ));
    }
}
