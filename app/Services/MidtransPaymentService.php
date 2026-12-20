<?php

namespace App\Services;

use App\Exceptions\PaymentGatewayException;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MidtransPaymentService
{
    public function startPayment(Booking $booking): Payment
    {
        $serverKey = config('services.midtrans.server_key');
        if (! is_string($serverKey) || $serverKey === '') {
            throw new PaymentGatewayException('Pembayaran belum dikonfigurasi. Hubungi administrator.');
        }

        $booking->loadMissing(['room', 'user']);
        $months = match ($booking->duration) {
            '3 months' => 3,
            '6 months' => 6,
            '1 year' => 12,
            default => throw new PaymentGatewayException('Durasi booking tidak valid untuk pembayaran.'),
        };
        $amount = $booking->room->price * $months;
        if (! is_int($amount) || $amount < 1) {
            throw new PaymentGatewayException('Jumlah pembayaran tidak valid.');
        }

        $split = Payment::splitAmount($amount);
        $payment = Payment::create([
            'booking_id' => $booking->id,
            'owner_id' => $booking->room->owner_id,
            'order_id' => 'SKOS-'.$booking->id.'-'.Str::upper(Str::random(10)),
            'gross_amount' => $amount,
            'platform_fee' => $split['platform_fee'],
            'owner_amount' => $split['owner_amount'],
            'status' => 'pending',
        ]);

        $payload = [
            'transaction_details' => [
                'order_id' => $payment->order_id,
                'gross_amount' => $payment->gross_amount,
            ],
            'item_details' => [[
                'id' => (string) $booking->room->id,
                'price' => $booking->room->price,
                'quantity' => $months,
                'name' => mb_substr($booking->room->name.' ('.$months.' bulan)', 0, 50),
            ]],
            'customer_details' => [
                'first_name' => $booking->user->name,
                'email' => $booking->user->email,
                'phone' => $booking->phone,
            ],
            'callbacks' => [
                'finish' => route('bookings.mine'),
            ],
        ];

        try {
            $response = Http::acceptJson()
                ->withBasicAuth($serverKey, '')
                ->timeout(20)
                ->post(config('services.midtrans.snap_url'), $payload)
                ->throw()
                ->json();
        } catch (ConnectionException|RequestException $exception) {
            $payment->update(['status' => 'failed']);
            $httpStatus = $exception instanceof RequestException
                ? $exception->response->status()
                : null;
            Log::error('Midtrans Snap request failed.', [
                'payment_id' => $payment->id,
                'exception' => $exception::class,
                'http_status' => $httpStatus,
            ]);

            if ($httpStatus === 401) {
                throw new PaymentGatewayException(
                    'Midtrans menolak Server Key (401). Periksa MIDTRANS_SERVER_KEY dan pastikan key Sandbox dipakai saat MIDTRANS_IS_PRODUCTION=false.',
                    previous: $exception
                );
            }

            throw new PaymentGatewayException('Checkout Midtrans gagal dibuat. Silakan coba lagi.', previous: $exception);
        }

        if (! is_array($response)
            || ! is_string($response['token'] ?? null)
            || ! is_string($response['redirect_url'] ?? null)) {
            $payment->update(['status' => 'failed']);
            Log::error('Midtrans Snap returned an incomplete response.', ['payment_id' => $payment->id]);

            throw new PaymentGatewayException('Midtrans memberikan respons checkout yang tidak valid. Silakan coba lagi.');
        }

        $payment->update([
            'snap_token' => $response['token'],
            'redirect_url' => $response['redirect_url'],
        ]);

        return $payment->refresh();
    }

    public function handleNotification(array $notification): void
    {
        $serverKey = config('services.midtrans.server_key');
        if (! is_string($serverKey) || $serverKey === '') {
            throw new PaymentGatewayException('Midtrans server key belum dikonfigurasi.');
        }

        $expectedSignature = hash(
            'sha512',
            $notification['order_id'].$notification['status_code'].$notification['gross_amount'].$serverKey
        );
        if (! hash_equals($expectedSignature, $notification['signature_key'])) {
            abort(403, 'Invalid Midtrans signature.');
        }

        $this->applyTransactionStatus($notification);
    }

    public function refreshStatus(Payment $payment): void
    {
        $serverKey = config('services.midtrans.server_key');
        if (! is_string($serverKey) || $serverKey === '') {
            throw new PaymentGatewayException('Midtrans server key belum dikonfigurasi.');
        }

        try {
            $notification = Http::acceptJson()
                ->withBasicAuth($serverKey, '')
                ->timeout(20)
                ->get(rtrim(config('services.midtrans.status_url'), '/').'/'.rawurlencode($payment->order_id).'/status')
                ->throw()
                ->json();
        } catch (ConnectionException|RequestException $exception) {
            $httpStatus = $exception instanceof RequestException
                ? $exception->response->status()
                : null;
            Log::warning('Midtrans status API request failed.', [
                'payment_id' => $payment->id,
                'http_status' => $httpStatus,
            ]);

            throw new PaymentGatewayException(
                $httpStatus === 401
                    ? 'Midtrans menolak Server Key saat memeriksa status pembayaran.'
                    : 'Status pembayaran belum dapat diperiksa ke Midtrans. Silakan muat ulang beberapa saat lagi.',
                previous: $exception
            );
        }

        if (! is_array($notification)
            || ($notification['order_id'] ?? null) !== $payment->order_id
            || ! is_string($notification['status_code'] ?? null)
            || ! is_string($notification['gross_amount'] ?? null)
            || ! is_string($notification['signature_key'] ?? null)
            || ! is_string($notification['transaction_status'] ?? null)) {
            Log::warning('Midtrans status API returned an invalid response.', ['payment_id' => $payment->id]);

            throw new PaymentGatewayException('Respons pemeriksaan status pembayaran dari Midtrans tidak valid.');
        }

        $this->handleNotification($notification);
    }

    private function applyTransactionStatus(array $notification): void
    {
        DB::transaction(function () use ($notification): void {
            $payment = Payment::where('order_id', $notification['order_id'])
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($this->amountMatches($payment, $notification['gross_amount']), 422, 'Invalid payment amount.');

            $transactionStatus = $notification['transaction_status'];
            $fraudStatus = $notification['fraud_status'] ?? null;
            $nextStatus = match (true) {
                $transactionStatus === 'settlement' => 'paid',
                $transactionStatus === 'capture' && $fraudStatus === 'accept' => 'paid',
                $transactionStatus === 'capture' && $fraudStatus === 'challenge' => 'pending',
                $transactionStatus === 'capture' && $fraudStatus === 'deny' => 'failed',
                in_array($transactionStatus, ['cancel', 'deny'], true) => 'failed',
                $transactionStatus === 'expire' => 'expired',
                in_array($transactionStatus, ['refund', 'partial_refund', 'chargeback'], true) => 'refunded',
                $transactionStatus === 'pending' => 'pending',
                default => null,
            };

            if ($nextStatus === null) {
                abort(422, 'Unsupported Midtrans transaction status.');
            }

            $payment->midtrans_status = $transactionStatus;
            $payment->transaction_id = $notification['transaction_id'] ?? $payment->transaction_id;
            $payment->payment_type = $notification['payment_type'] ?? $payment->payment_type;

            if ($payment->status !== 'refunded') {
                if ($nextStatus === 'refunded' || $payment->status === 'pending' || $nextStatus === 'paid') {
                    $payment->status = $nextStatus;
                }

                if ($payment->status === 'paid' && $payment->paid_at === null) {
                    $payment->paid_at = now();
                }
            }

            $payment->save();

            if ($payment->status === 'paid') {
                $payment->booking?->room()->update(['status' => 'occupied']);
            }
        });
    }

    private function amountMatches(Payment $payment, string $grossAmount): bool
    {
        if (! preg_match('/^\d+(?:\.\d{1,2})?$/D', $grossAmount)) {
            return false;
        }

        [$whole, $fraction] = array_pad(explode('.', $grossAmount, 2), 2, '');
        $whole = ltrim($whole, '0') ?: '0';
        $fraction = rtrim($fraction, '0');

        return $whole === (string) $payment->gross_amount && $fraction === '';
    }
}
