<?php

namespace App\Http\Controllers;

use App\Models\OwnerProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OwnerProfileController extends Controller
{
    public function index()
    {
        $ownerProfile = $this->profile();

        return view('owner.profile.edit', compact('ownerProfile'));
    }

    public function update(Request $request)
    {
        $ownerProfile = $this->profile();
        $validated = $request->validate([
            'business_name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', Rule::unique('owner_profiles', 'slug')->ignore($ownerProfile->id)],
            'tagline' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'story' => ['nullable', 'string', 'max:5000'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'logo_path' => ['nullable', 'image', 'max:2048'],
            'photo_path' => ['nullable', 'image', 'max:5120'],
        ]);

        $baseSlug = Str::slug($validated['slug'] ?: $validated['business_name']) ?: 'pemilik';
        $slug = $baseSlug;
        $suffix = 2;
        while (OwnerProfile::where('slug', $slug)->where('id', '!=', $ownerProfile->id)->exists()) {
            $slug = $baseSlug.'-'.$suffix++;
        }
        $validated['slug'] = $slug;

        foreach (['logo_path', 'photo_path'] as $imageField) {
            if ($request->hasFile($imageField)) {
                if ($ownerProfile->{$imageField}) {
                    Storage::disk('public')->delete($ownerProfile->{$imageField});
                }
                $validated[$imageField] = $request->file($imageField)->store('owner-profiles', 'public');
            } else {
                unset($validated[$imageField]);
            }
        }

        $ownerProfile->update($validated);

        return redirect()->route('owner.profile.edit')->with('success', 'Profil bisnis berhasil diperbarui.');
    }

    private function profile(): OwnerProfile
    {
        $owner = auth()->user();
        $slug = (Str::slug($owner->name) ?: 'pemilik').'-'.$owner->id;

        return OwnerProfile::firstOrCreate(
            ['owner_id' => $owner->id],
            ['business_name' => $owner->name, 'slug' => $slug]
        );
    }
}
