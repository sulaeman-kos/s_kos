<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentGatewayException;
use App\Models\Booking;
use App\Models\Profile;
use App\Models\Payment;
use App\Models\Room;
use App\Services\MidtransPaymentService;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function index()
    {
        $profile = Profile::first();
        $bookings = Booking::with('room')->orderBy('created_at', 'desc')->get();

        return view('admin.bookings.index', compact('bookings', 'profile'));
    }

    public function mine(Request $request, MidtransPaymentService $payments)
    {
        if ($request->filled('order_id')) {
            $validated = $request->validate([
                'order_id' => ['required', 'string', 'max:255'],
            ]);
            $payment = Payment::with('booking')->where('order_id', $validated['order_id'])->firstOrFail();
            abort_unless($payment->booking?->user_id === $request->user()->id, 404);

            try {
                $payments->refreshStatus($payment);
            } catch (PaymentGatewayException $exception) {
                return redirect()->route('bookings.mine')->withErrors(['payment' => $exception->getMessage()]);
            }

            $status = $payment->fresh()->status;
            $message = match ($status) {
                'paid' => 'Pembayaran berhasil dikonfirmasi Midtrans.',
                'pending' => 'Midtrans masih memproses pembayaran. Status akan diperbarui setelah terkonfirmasi.',
                default => 'Status pembayaran: '.ucfirst($status).'.',
            };

            return redirect()->route('bookings.mine')->with('payment_status', $message);
        }

        $bookings = auth()->user()->bookings()->with(['room.reviews', 'payments'])->latest()->get();
        $profile = Profile::first();

        return view('pages.bookings.index', compact('bookings', 'profile'));
    }

    public function ownerIndex()
    {
        $profile = Profile::first();
        $bookings = Booking::with(['room', 'user', 'payments'])
            ->whereHas('room', fn ($query) => $query->where('owner_id', auth()->id()))
            ->latest()
            ->get();

        return view('owner.bookings.index', compact('bookings', 'profile'));
    }

    public function create()
    {
        $profile = Profile::first();
        $rooms = Room::orderBy('name')->get();

        return view('admin.bookings.create', compact('profile', 'rooms'));
    }

    public function store(Request $request, MidtransPaymentService $payments)
    {
        if ($request->routeIs('admin.bookings.store')) {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'phone' => 'required|string|max:255',
                'email' => 'required|string|email|max:255',
                'duration' => 'required|string|max:255',
                'room_id' => 'required|exists:rooms,id',
            ]);

            Booking::create($validated);

            return redirect()->route('admin.bookings.index')->with('success', 'Booking berhasil ditambahkan.');
        }

        $validated = $request->validate([
            'phone' => 'required|string|max:255',
            'duration' => 'required|in:3 months,6 months,1 year',
            'room_id' => 'required|exists:rooms,id',
        ]);

        $room = Room::findOrFail($validated['room_id']);
        if ($room->status !== 'available') {
            return back()->withErrors(['room_id' => 'Kos ini sedang tidak tersedia.'])->withInput();
        }
        abort_if($room->owner_id === $request->user()->id, 403, 'Pemilik tidak dapat memesan listing sendiri.');

        $booking = Booking::create([
            'user_id' => $request->user()->id,
            'name' => $request->user()->name,
            'email' => $request->user()->email,
            'phone' => $validated['phone'],
            'duration' => $validated['duration'],
            'room_id' => $room->id,
        ]);

        try {
            $payment = $payments->startPayment($booking);
        } catch (PaymentGatewayException $exception) {
            return redirect()->route('bookings.mine')->withErrors(['payment' => $exception->getMessage()]);
        }

        return redirect()->away($payment->redirect_url);
    }

    public function edit(Booking $booking)
    {
        $profile = Profile::first();
        $rooms = Room::orderBy('name')->get();

        return view('admin.bookings.edit', compact('booking', 'profile', 'rooms'));
    }

    public function update(Request $request, Booking $booking)
    {
        // $request->validate([
        //     'name' => 'required|string|max:255',
        //     'phone' => 'required|string|max:255',
        //     'email' => 'required|string|email|max:255',
        //     'duration' => 'required|string|max:255',
        // ]);

        // $data = $request->only(['name', 'phone', 'email', 'duration']);

        // $booking->update($data);

        // return redirect()
        //     ->back()
        //     ->with('success', 'Book berhasil diperbarui.');
    }

    public function destroy(Booking $booking)
    {
        $booking->delete();

        return redirect()
            ->back()
            ->with('success', 'Book berhasil dihapus.');
    }
}
