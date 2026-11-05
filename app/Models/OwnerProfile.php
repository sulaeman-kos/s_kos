<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OwnerProfile extends Model
{
    protected $fillable = [
        'owner_id',
        'business_name',
        'slug',
        'tagline',
        'description',
        'story',
        'contact_email',
        'phone',
        'logo_path',
        'photo_path',
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}
