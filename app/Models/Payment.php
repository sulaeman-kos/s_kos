<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'booking_id',
        'owner_id',
        'order_id',
        'transaction_id',
        'payment_type',
        'gross_amount',
        'platform_fee',
        'owner_amount',
        'status',
        'midtrans_status',
        'snap_token',
        'redirect_url',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'gross_amount' => 'integer',
            'platform_fee' => 'integer',
            'owner_amount' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * Pecah nilai transaksi menjadi komisi platform dan bagian owner.
     *
     * @return array{platform_fee:int, owner_amount:int}
     */
    public static function splitAmount(int $gross): array
    {
        $rate = max(0.0, min(1.0, (float) config('skos.commission_rate', 0)));
        $fee = (int) round($gross * $rate);
        $fee = max(0, min($gross, $fee));

        return ['platform_fee' => $fee, 'owner_amount' => $gross - $fee];
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}
