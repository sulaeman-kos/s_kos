<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\ContactMessage;
use App\Models\Payment;
use App\Models\Room;
use App\Models\RoomReview;

class OwnerDashboardController extends Controller
{
    public function index()
    {
        $owner = auth()->user();
        $roomIds = Room::where('owner_id', $owner->id)->select('id');
        $stats = [
            'listings' => Room::where('owner_id', $owner->id)->count(),
            'available' => Room::where('owner_id', $owner->id)->where('status', 'available')->count(),
            'bookings' => Booking::whereIn('room_id', $roomIds)->count(),
            'paid' => Payment::where('owner_id', $owner->id)->where('status', 'paid')->count(),
            'messages' => ContactMessage::where('owner_id', $owner->id)->count(),
        ];
        $recentBookings = Booking::with(['room', 'user', 'payments'])
            ->whereIn('room_id', $roomIds)
            ->latest()
            ->take(5)
            ->get();
        $recentReviews = RoomReview::with(['room', 'user'])
            ->whereIn('room_id', $roomIds)
            ->latest()
            ->take(5)
            ->get();

        return view('owner.dashboard', compact('stats', 'recentBookings', 'recentReviews'));
    }
}
