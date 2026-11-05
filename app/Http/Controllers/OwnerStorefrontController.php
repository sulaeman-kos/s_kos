<?php

namespace App\Http\Controllers;

use App\Models\OwnerProfile;
use App\Models\Profile;

class OwnerStorefrontController extends Controller
{
    public function show(OwnerProfile $ownerProfile)
    {
        abort_unless($ownerProfile->owner?->role === 'owner', 404);
        $ownerProfile->load([
            'owner.rooms' => fn ($query) => $query
                ->withAvg('reviews', 'rating')
                ->withAvg('reviews', 'environment_rating')
                ->latest(),
        ]);
        $profile = Profile::first();

        return view('pages.owners.show', compact('ownerProfile', 'profile'));
    }
}
