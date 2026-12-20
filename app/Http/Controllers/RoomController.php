<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Profile;
use App\Models\Room;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:120'],
            'min_price' => ['nullable', 'integer', 'min:0'],
            'max_price' => ['nullable', 'integer', 'min:0'],
            'facility' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:available,occupied,maintenance'],
            'verified' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:latest,price_asc,price_desc,rating'],
        ]);

        $rooms = Room::withAvg('reviews', 'rating')
            ->filter($filters)
            ->get();
        $profile = Profile::first();
        $contact = Contact::first();

        return view('pages.rooms.index', compact('rooms', 'profile', 'contact'));
    }

    public function show($slug)
    {
        $room = Room::with(['facilities', 'reviews.user', 'owner.ownerProfile'])
            ->withAvg('reviews', 'rating')
            ->withAvg('reviews', 'environment_rating')
            ->where('slug', $slug)
            ->firstOrFail();
        $relatedRooms = Room::where('id', '!=', $room->id)->latest()->take(3)->get();
        $profile = Profile::first();
        $contact = Contact::first();
        $hasPaidBooking = auth()->check() && $room->bookings()
            ->where('user_id', auth()->id())
            ->whereHas('payments', fn ($query) => $query->where('status', 'paid'))
            ->exists();
        $existingReview = auth()->check()
            ? $room->reviews()->where('user_id', auth()->id())->first()
            : null;

        return view('pages.rooms.show', compact('room', 'profile', 'relatedRooms', 'contact', 'hasPaidBooking', 'existingReview'));
    }
}
