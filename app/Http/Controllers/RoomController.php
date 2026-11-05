<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Profile;
use App\Models\Room;

class RoomController extends Controller
{
    public function index()
    {
        $roomsQuery = Room::withAvg('reviews', 'rating');
        if ($search = request('search')) {
            $roomsQuery->where(function ($query) use ($search) {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('city', 'like', '%'.$search.'%')
                    ->orWhere('address', 'like', '%'.$search.'%');
            });
        }
        $rooms = $roomsQuery->latest()->get();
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
