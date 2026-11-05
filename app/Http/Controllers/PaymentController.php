<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentGatewayException;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Profile;
use App\Services\MidtransPaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function retry(Request $request, Booking $booking, MidtransPaymentService $payments)
    {
        abort_unless($booking->user_id === $request->user()->id, 404);
        abort_if($booking->payments()->where('status', 'paid')->exists(), 409, 'Booking ini sudah dibayar.');

        $latestPayment = $booking->payments()->latest('id')->first();
        if ($latestPayment?->status === 'pending' && $latestPayment->redirect_url) {
            return redirect()->away($latestPayment->redirect_url);
        }

        try {
            $payment = $payments->startPayment($booking);
        } catch (PaymentGatewayException $exception) {
            return redirect()->route('bookings.mine')->withErrors(['payment' => $exception->getMessage()]);
        }

        return redirect()->away($payment->redirect_url);
    }

    public function index()
    {
        $payments = Payment::with(['booking.room', 'booking.user', 'owner'])
            ->latest()
            ->paginate(25);
        $profile = Profile::first();

        return view('admin.payments.index', compact('payments', 'profile'));
    }
}
