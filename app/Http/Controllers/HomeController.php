<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Room;
use App\Models\User;
use App\Models\Profile;
use App\Models\Setting;
use App\Models\Facility;
use App\Models\FrequentlyAskedQuestion;
use App\Models\Principle;
use App\Models\Testimonial;
use App\Models\WhyChooseUs;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    //
    public function index()
    {
        $profile = Profile::first();
        $contact = Contact::first();
        $featuredRooms = Room::with(['facilities', 'owner.ownerProfile'])
            ->withAvg('reviews', 'rating')
            ->withAvg('reviews', 'environment_rating')
            ->where('status', 'available')
            ->orderBy('price')
            ->take(6)
            ->get();
        $ownerCount = User::where('role', 'owner')->whereHas('rooms')->count();
        $roomCount = Room::where('status', 'available')->count();

        return view('index', compact('profile', 'contact', 'featuredRooms', 'ownerCount', 'roomCount'));
    }
    public function about()
    {
        $profile = Profile::first();
        $principles = Principle::all();
        $testimonials = Testimonial::all();
        $contact = Contact::first();
        return view('pages.about', compact('profile', 'principles', 'testimonials', 'contact'));
    }
    public function contact()
    {
        $profile = Profile::first();
        $principles = Principle::all();
        $testimonials = Testimonial::all();
        $contact = Contact::first();
        $faqs = FrequentlyAskedQuestion::all();
        return view('pages.contact', compact('profile', 'principles', 'testimonials', 'contact', 'faqs'));
    }
}
