<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\Profile;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class FacilityManagementController extends Controller
{
    public function index()
    {
        $profile = Profile::first();
        $facilities = $this->facilities()->with('room')->latest()->get();

        return view('admin.facilities.index', compact('facilities', 'profile'));
    }

    public function create()
    {
        $profile = Profile::first();
        $rooms = $this->rooms()->orderBy('name')->get();

        return view('admin.facilities.create', compact('profile', 'rooms'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'room_id' => ['required', $this->roomRule()],
            'name' => 'required|string|max:255',
            'categories' => 'required|string|max:255',
            'description' => 'required|string',
            'image' => 'nullable|image|mimes:jpg,jpeg,png|max:2040',
        ]);

        $data = $request->only(['room_id', 'name', 'categories', 'description']);

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('facilities', 'public');
        }

        Facility::create($data);

        return redirect($this->route('index'))->with('success', 'Fasilitas berhasil ditambahkan.');
    }

    public function edit(Facility $facility)
    {
        $profile = Profile::first();
        $rooms = $this->rooms()->orderBy('name')->get();
        $this->authorizeFacility($facility);

        return view('admin.facilities.edit', compact('facility', 'profile', 'rooms'));
    }

    public function update(Request $request, Facility $facility)
    {
        $this->authorizeFacility($facility);
        $request->validate([
            'room_id' => ['required', $this->roomRule()],
            'name' => 'required|string|max:255',
            'categories' => 'required|string|max:255',
            'description' => 'required|string',
            'image' => 'nullable|image|mimes:jpg,jpeg,png|max:2040',
        ]);

        $data = $request->only(['room_id', 'name', 'categories', 'description']);

        if ($request->hasFile('image')) {
            // Hapus gambar lama jika ada
            if ($facility->image_path && Storage::disk('public')->exists($facility->image_path)) {
                Storage::disk('public')->delete($facility->image_path);
            }

            $data['image_path'] = $request->file('image')->store('facilities', 'public');
        }

        $facility->update($data);

        return redirect($this->route('index'))->with('success', 'Fasilitas berhasil diperbarui.');
    }

    public function destroy(Facility $facility)
    {
        $this->authorizeFacility($facility);

        if ($facility->image_path && Storage::disk('public')->exists($facility->image_path)) {
            Storage::disk('public')->delete($facility->image_path);
        }

        $facility->delete();

        return redirect($this->route('index'))->with('success', 'Fasilitas berhasil dihapus.');
    }

    private function rooms()
    {
        return auth()->user()->role === 'owner'
            ? Room::where('owner_id', auth()->id())
            : Room::query();
    }

    private function facilities()
    {
        return auth()->user()->role === 'owner'
            ? Facility::whereHas('room', fn ($query) => $query->where('owner_id', auth()->id()))
            : Facility::query();
    }

    private function roomRule()
    {
        return auth()->user()->role === 'owner'
            ? Rule::exists('rooms', 'id')->where(fn ($query) => $query->where('owner_id', auth()->id()))
            : Rule::exists('rooms', 'id');
    }

    private function authorizeFacility(Facility $facility): void
    {
        abort_unless($this->facilities()->whereKey($facility->id)->exists(), 404);
    }

    private function route(string $action, ?Facility $facility = null): string
    {
        $name = auth()->user()->role === 'owner' ? 'owner.facilities.' : 'admin.facilities.';

        return route($name.$action, $facility);
    }
}
