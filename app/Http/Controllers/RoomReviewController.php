<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Room;
use App\Models\RoomReview;
use Illuminate\Http\Request;

class RoomReviewController extends Controller
{
    public function store(Request $request, Room $room)
    {
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'environment_rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['required', 'string', 'max:2000'],
        ]);

        abort_unless(
            Booking::where('room_id', $room->id)
                ->where('user_id', $request->user()->id)
                ->whereHas('payments', fn ($query) => $query->where('status', 'paid'))
                ->exists(),
            403,
            'Review hanya dapat diberikan setelah pembayaran booking berhasil.'
        );

        if (RoomReview::where('room_id', $room->id)->where('user_id', $request->user()->id)->exists()) {
            return back()->withErrors(['review' => 'Anda sudah memberikan review untuk kos ini.']);
        }

        RoomReview::create([
            'room_id' => $room->id,
            'user_id' => $request->user()->id,
            ...$validated,
        ]);

        return back()->with('success', 'Terima kasih, review Anda berhasil dikirim.');
    }
}
