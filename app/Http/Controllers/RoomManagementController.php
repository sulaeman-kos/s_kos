<?php

namespace App\Http\Controllers;

use App\Models\Media;
use App\Models\Profile;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class RoomManagementController extends Controller
{
    public function index()
    {
        $rooms = $this->rooms()->get();
        $profile = Profile::first();

        return view('admin.rooms.index', compact('rooms', 'profile'));
    }

    public function create()
    {
        $profile = Profile::first();

        return view('admin.rooms.create', compact('profile'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|integer',
            'size' => 'required|string',
            'city' => 'required|string|max:120',
            'address' => 'required|string|max:1000',
            'status' => 'required|in:available,occupied,maintenance',
            'description' => 'required|string',
            'cover_image' => 'required|image|max:2048',
            'media.*' => 'file|mimes:jpeg,png,jpg,mp4|max:20480',
        ]);

        $data = $request->only(['name', 'city', 'address', 'price', 'size', 'status', 'description']);
        $data['slug'] = $this->uniqueSlug($validated['name'], $validated['city']);
        $data['owner_id'] = $request->user()->role === 'owner' ? $request->user()->id : null;

        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $request->file('cover_image')->store('rooms', 'public');
        }
        $room = Room::create($data);
        if ($request->hasFile('media')) {
            foreach ($request->file('media') as $index => $file) {
                $filePath = $file->store('rooms', 'public');
                $type = $file->getMimeType() === 'video/mp4' ? 'video' : 'image';

                Media::create([
                    'room_id' => $room->id,
                    'file_url' => $filePath,
                    'type' => $type,
                    'order' => $index,
                ]);
            }
        }

        return redirect($this->roomRoute('index'))->with('success', 'Data kamar berhasil ditambahkan!');
    }

    public function edit($id)
    {
        $profile = Profile::first();
        $room = $this->rooms()->findOrFail($id);

        return view('admin.rooms.edit', compact('room', 'profile'));
    }

    public function update(Request $request, $id)
    {
        $room = $this->rooms()->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|integer',
            'size' => 'required|string',
            'city' => 'required|string|max:120',
            'address' => 'required|string|max:1000',
            'status' => 'required|in:available,occupied,maintenance',
            'description' => 'required|string',
            'cover_image' => 'nullable|image|max:2048',
            'media.*' => 'file|mimes:jpeg,png,jpg,mp4|max:20480',
        ]);

        $data = $request->only(['name', 'city', 'address', 'price', 'size', 'status', 'description']);
        $data['slug'] = $this->uniqueSlug($validated['name'], $validated['city'], $room->id);

        if ($request->has('delete_media')) {
            foreach ($request->delete_media as $mediaId) {
                $media = Media::find($mediaId);
                if ($media && $media->room_id === $room->id) {
                    Storage::disk('public')->delete('rooms/'.basename($media->file_url));
                    $media->delete(); // Hapus dari database
                }
            }
        }

        if ($request->hasFile('cover_image')) {

            $data['cover_image'] = $request->file('cover_image')->store('rooms', 'public');
        }

        $room->update($data);

        if ($request->hasFile('media')) {
            foreach ($request->file('media') as $index => $file) {
                $filePath = $file->store('rooms', 'public');
                $type = $file->getMimeType() === 'video/mp4' ? 'video' : 'image';

                Media::create([
                    'room_id' => $room->id,
                    'file_url' => $filePath,
                    'type' => $type,
                    'order' => $index,
                ]);
            }
        }

        return redirect($this->roomRoute('index'))->with('success', 'Data kamar berhasil diperbarui!');
    }

    // 🔹 Hapus data kamar
    public function destroy($id)
    {
        $room = $this->rooms()->findOrFail($id);
        foreach ($room->media as $media) {
            Storage::disk('public')->delete('rooms/'.basename($media->file_url));
            $media->delete();
        }
        $room->delete();

        return redirect($this->roomRoute('index'))->with('success', 'Data kamar berhasil dihapus!');
    }

    private function rooms()
    {
        return auth()->user()->role === 'owner'
            ? Room::where('owner_id', auth()->id())
            : Room::query();
    }

    private function roomRoute(string $action, ?int $id = null)
    {
        $route = auth()->user()->role === 'owner' ? 'owner.rooms.' : 'admin.rooms.';

        return $id === null ? route($route.$action) : route($route.$action, $id);
    }

    private function uniqueSlug(string $name, string $city, ?int $exceptId = null): string
    {
        $base = Str::slug($name.' '.$city);
        $slug = $base;
        $suffix = 2;

        while (Room::where('slug', $slug)
            ->when($exceptId, fn ($query) => $query->where('id', '!=', $exceptId))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
