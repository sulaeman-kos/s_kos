<?php

namespace App\Http\Controllers;

use App\Models\Profile;
use Illuminate\Http\Request;
use App\Models\ContactMessage;
use App\Models\OwnerProfile;
use App\Models\Room;

class ContactMessageController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $profile = Profile::first();
        $messages = ContactMessage::whereNull('owner_id')->latest()->paginate(10);
        return view('admin.messages.index', compact('messages', 'profile'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255',
            'phone' => 'required|string|max:255',
            'subject' => 'required|string|max:255',
            'message' => 'required|string',
        ]);

        ContactMessage::create($validated);

        return redirect()
            ->back()
            ->with('success', 'Pesan kontak berhasil dikirim.');
    }

    public function storeForRoom(Request $request, Room $room)
    {
        abort_unless($room->owner_id && $room->owner?->role === 'owner', 404);

        return $this->createOwnerMessage($request, $room->owner_id, $room->id, route('rooms.show', $room->slug));
    }

    public function storeForOwner(Request $request, OwnerProfile $ownerProfile)
    {
        abort_unless($ownerProfile->owner?->role === 'owner', 404);

        return $this->createOwnerMessage(
            $request,
            $ownerProfile->owner_id,
            null,
            route('owners.show', $ownerProfile->slug)
        );
    }

    public function ownerIndex()
    {
        $messages = ContactMessage::where('owner_id', auth()->id())
            ->with('room')
            ->latest()
            ->paginate(15);

        return view('owner.messages.index', compact('messages'));
    }

    public function ownerShow(ContactMessage $contactMessage)
    {
        abort_unless($contactMessage->owner_id === auth()->id(), 404);

        return view('owner.messages.show', compact('contactMessage'));
    }

    public function ownerDestroy(ContactMessage $contactMessage)
    {
        abort_unless($contactMessage->owner_id === auth()->id(), 404);
        $contactMessage->delete();

        return redirect()->route('owner.messages.index')->with('success', 'Pesan berhasil dihapus.');
    }

    /**
     * Display the specified resource.
     */
    public function show(ContactMessage $contactMessage)
    {
        abort_unless($contactMessage->owner_id === null, 404);

        return view('admin.messages.show', compact('contactMessage'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(ContactMessage $contactMessage)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, ContactMessage $contactMessage)
    {
        abort_unless($contactMessage->owner_id === null, 404);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255',
            'phone' => 'required|string|max:255',
            'subject' => 'required|string|max:255',
            'message' => 'required|string',
        ]);

        $data = $request->only(['name', 'email', 'phone', 'subject', 'message']);

        $contactMessage->update($data);
        return redirect()
            ->back()
            ->with('success', 'Pesan kontak berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ContactMessage $contactMessage)
    {
        abort_unless($contactMessage->owner_id === null, 404);

        $contactMessage->delete();

        return redirect()
            ->back()
            ->with('success', 'Pesan kontak berhasil dihapus.');
    }

    private function createOwnerMessage(Request $request, int $ownerId, ?int $roomId, string $redirect)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        ContactMessage::create([
            ...$validated,
            'owner_id' => $ownerId,
            'room_id' => $roomId,
        ]);

        return redirect($redirect)->with('success', 'Pesan berhasil dikirim kepada pemilik kos.');
    }
}
