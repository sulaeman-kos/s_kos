<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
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
