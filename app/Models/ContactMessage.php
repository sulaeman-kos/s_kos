<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
    protected $fillable = [
        'owner_id',
        'room_id',
        'name',
        'email',
        'phone',
        'subject',
        'message',
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }
}
