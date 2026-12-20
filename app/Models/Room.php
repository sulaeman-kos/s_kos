<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'city',
        'address',
        'owner_id',
        'price',
        'size',
        'status',
        'description',
        'cover_image',
    ];

    // is_verified/verified_at/verified_by sengaja tidak masuk $fillable:
    // hanya admin yang boleh mengubahnya (lihat RoomManagementController@verify).
    protected function casts(): array
    {
        return [
            'is_verified' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function scopeVerified(Builder $query): Builder
    {
        return $query->where('is_verified', true);
    }

    /**
     * Filter pencarian publik: kata kunci, kota, rentang harga, fasilitas,
     * status, hanya yang terverifikasi, serta urutan.
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        $like = fn (string $value) => '%'.$value.'%';

        $min = filled($filters['min_price'] ?? null) ? (int) $filters['min_price'] : null;
        $max = filled($filters['max_price'] ?? null) ? (int) $filters['max_price'] : null;
        if ($min !== null && $max !== null && $min > $max) {
            [$min, $max] = [$max, $min];
        }

        $query
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->where(function ($q) use ($search, $like) {
                $q->where('name', 'like', $like($search))
                    ->orWhere('city', 'like', $like($search))
                    ->orWhere('address', 'like', $like($search));
            }))
            ->when($filters['city'] ?? null, fn ($q, $city) => $q->where('city', 'like', $like($city)))
            ->when($min !== null, fn ($q) => $q->where('price', '>=', $min))
            ->when($max !== null, fn ($q) => $q->where('price', '<=', $max))
            ->when($filters['facility'] ?? null, fn ($q, $facility) => $q->whereHas(
                'facilities',
                fn ($f) => $f->where('name', 'like', $like($facility))
            ))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when(! empty($filters['verified']), fn ($q) => $q->where('is_verified', true));

        return match ($filters['sort'] ?? 'latest') {
            'price_asc' => $query->orderBy('price')->orderByDesc('id'),
            'price_desc' => $query->orderByDesc('price')->orderByDesc('id'),
            'rating' => $query->orderByDesc('reviews_avg_rating')->orderByDesc('id'),
            default => $query->latest()->orderByDesc('id'),
        };
    }

    public function facilities()
    {
        return $this->hasMany(Facility::class);
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function reviews()
    {
        return $this->hasMany(RoomReview::class);
    }

    public function media()
    {
        return $this->hasMany(Media::class);
    }
}
