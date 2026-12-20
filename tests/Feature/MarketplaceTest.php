<?php

use App\Models\Booking;
use App\Models\Facility;
use App\Models\Payment;
use App\Models\Profile;
use App\Models\Room;
use App\Models\User;
use App\Models\WithdrawalRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function createMarketplaceRoom(array $attributes = []): Room
{
    $owner = $attributes['owner_id'] ?? User::factory()->create(['role' => 'owner'])->id;

    return Room::create(array_merge([
        'name' => 'Kos Nyaman',
        'slug' => 'kos-nyaman-bandung',
        'city' => 'Bandung',
        'address' => 'Jl. Merdeka No. 1',
        'owner_id' => $owner,
        'price' => 1500000,
        'size' => '3x4',
        'status' => 'available',
        'description' => 'Kamar yang nyaman',
        'cover_image' => 'rooms/kos.jpg',
    ], $attributes));
}

test('a guest must log in before requesting a booking', function () {
    $room = createMarketplaceRoom();

    $this->post(route('bookings.customer.store'), [
        'room_id' => $room->id,
        'phone' => '08123456789',
        'duration' => '3 months',
    ])->assertRedirect(route('login'));

    $this->assertDatabaseCount('bookings', 0);
});

test('admin can still add a booking manually', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $room = createMarketplaceRoom();

    $this->actingAs($admin)->post(route('admin.bookings.store'), [
        'name' => 'Penyewa Manual',
        'phone' => '08123456789',
        'email' => 'penyewa@example.test',
        'duration' => '3 months',
        'room_id' => $room->id,
    ])->assertRedirect(route('admin.bookings.index'));

    $this->assertDatabaseHas('bookings', [
        'name' => 'Penyewa Manual',
        'user_id' => null,
        'room_id' => $room->id,
    ]);
});

test('a tenant booking is tied to their account and enables a review', function () {
    $tenant = User::factory()->create(['role' => 'tenant']);
    $room = createMarketplaceRoom();
    config(['services.midtrans.server_key' => 'test-server-key']);
    Http::fake([
        'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
            'token' => 'snap-test-token',
            'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-test-token',
        ], 201),
    ]);

    $this->actingAs($tenant)->post(route('bookings.customer.store'), [
        'room_id' => $room->id,
        'phone' => '08123456789',
        'duration' => '6 months',
    ])->assertRedirect('https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-test-token');

    $booking = Booking::firstOrFail();
    expect($booking->user_id)->toBe($tenant->id)
        ->and($booking->name)->toBe($tenant->name)
        ->and($booking->email)->toBe($tenant->email);
    $payment = Payment::firstOrFail();
    expect($payment->booking_id)->toBe($booking->id)
        ->and($payment->owner_id)->toBe($room->owner_id)
        ->and($payment->gross_amount)->toBe($room->price * 6)
        ->and($payment->snap_token)->toBe('snap-test-token');

    Http::assertSent(fn ($request) => $request->url() === config('services.midtrans.snap_url')
        && $request->hasHeader('Authorization')
        && $request['transaction_details']['gross_amount'] === $room->price * 6
        && $request['item_details'][0]['quantity'] === 6);

    config(['services.midtrans.server_key' => 'test-server-key']);
    $notification = [
        'order_id' => $payment->order_id,
        'status_code' => '200',
        'gross_amount' => number_format($payment->gross_amount, 2, '.', ''),
        'transaction_status' => 'settlement',
    ];
    $notification['signature_key'] = hash('sha512', $notification['order_id'].$notification['status_code'].$notification['gross_amount'].'test-server-key');
    $this->postJson(route('midtrans.notifications'), $notification)->assertOk();

    Profile::create([
        'name' => 'S-Kos',
        'slogan' => 'Kos nyaman',
        'description' => 'Deskripsi',
        'story' => 'Cerita',
        'logo_path' => 'logo.png',
        'photo_path' => 'photo.png',
    ]);
    $this->actingAs($tenant)->get(route('bookings.mine'))->assertOk()->assertSee('Bagikan pengalaman menginap');
    $this->actingAs($tenant)->post(route('rooms.reviews.store', $room), [
        'rating' => 5,
        'environment_rating' => 4,
        'comment' => 'Lokasinya nyaman dan bersih.',
    ])->assertRedirect();

    $this->assertDatabaseHas('room_reviews', [
        'room_id' => $room->id,
        'user_id' => $tenant->id,
        'rating' => 5,
        'environment_rating' => 4,
    ]);
    expect($room->fresh()->status)->toBe('occupied');
});

test('Midtrans webhook verifies its signature and records a paid transaction once', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $tenant = User::factory()->create(['role' => 'tenant']);
    $room = createMarketplaceRoom(['owner_id' => $owner->id]);
    $booking = Booking::create([
        'user_id' => $tenant->id,
        'name' => $tenant->name,
        'email' => $tenant->email,
        'phone' => '08123456789',
        'duration' => '3 months',
        'room_id' => $room->id,
    ]);
    $payment = Payment::create([
        'booking_id' => $booking->id,
        'owner_id' => $owner->id,
        'order_id' => 'SKOS-TEST-ORDER',
        'gross_amount' => 4500000,
        'status' => 'pending',
    ]);
    config(['services.midtrans.server_key' => 'test-server-key']);
    $payload = [
        'order_id' => $payment->order_id,
        'status_code' => '200',
        'gross_amount' => '4500000.00',
        'transaction_status' => 'settlement',
        'transaction_id' => 'midtrans-tx-1',
        'payment_type' => 'bank_transfer',
    ];
    $payload['signature_key'] = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'test-server-key');

    $this->postJson(route('midtrans.notifications'), $payload)->assertOk();
    $this->postJson(route('midtrans.notifications'), $payload)->assertOk();

    expect($payment->fresh()->status)->toBe('paid')
        ->and($payment->fresh()->transaction_id)->toBe('midtrans-tx-1')
        ->and($payment->fresh()->paid_at)->not->toBeNull();
    expect($room->fresh()->status)->toBe('occupied');
});

test('returning from Midtrans checks the server status instead of trusting URL parameters', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $tenant = User::factory()->create(['role' => 'tenant']);
    $room = createMarketplaceRoom(['owner_id' => $owner->id]);
    $booking = Booking::create([
        'user_id' => $tenant->id,
        'name' => $tenant->name,
        'email' => $tenant->email,
        'phone' => '08123456789',
        'duration' => '3 months',
        'room_id' => $room->id,
    ]);
    $payment = Payment::create([
        'booking_id' => $booking->id,
        'owner_id' => $owner->id,
        'order_id' => 'SKOS-RETURN-ORDER',
        'gross_amount' => 4500000,
        'status' => 'pending',
    ]);
    config(['services.midtrans.server_key' => 'test-server-key']);
    $status = [
        'order_id' => $payment->order_id,
        'status_code' => '200',
        'gross_amount' => '4500000.00',
        'transaction_status' => 'settlement',
        'transaction_id' => 'midtrans-return-tx',
        'payment_type' => 'bank_transfer',
    ];
    $status['signature_key'] = hash('sha512', $status['order_id'].$status['status_code'].$status['gross_amount'].'test-server-key');
    Http::fake([
        'api.sandbox.midtrans.com/v2/*/status' => Http::response($status),
    ]);

    $this->actingAs($tenant)->get(route('bookings.mine', [
        'order_id' => $payment->order_id,
        'status_code' => '201',
        'transaction_status' => 'pending',
    ]))->assertRedirect(route('bookings.mine'))
        ->assertSessionHas('payment_status', 'Pembayaran berhasil dikonfirmasi Midtrans.');

    expect($payment->fresh()->status)->toBe('paid')
        ->and($payment->fresh()->transaction_id)->toBe('midtrans-return-tx')
        ->and($room->fresh()->status)->toBe('occupied');

    Http::assertSent(fn ($request) => $request->url() === config('services.midtrans.status_url').'/'.$payment->order_id.'/status'
        && $request->hasHeader('Authorization'));
});

test('a forged settlement URL does not mark a pending Midtrans transaction as paid', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $tenant = User::factory()->create(['role' => 'tenant']);
    $room = createMarketplaceRoom(['owner_id' => $owner->id]);
    $booking = Booking::create([
        'user_id' => $tenant->id,
        'name' => $tenant->name,
        'email' => $tenant->email,
        'phone' => '08123456789',
        'duration' => '3 months',
        'room_id' => $room->id,
    ]);
    $payment = Payment::create([
        'booking_id' => $booking->id,
        'owner_id' => $owner->id,
        'order_id' => 'SKOS-PENDING-RETURN',
        'gross_amount' => 4500000,
        'status' => 'pending',
    ]);
    config(['services.midtrans.server_key' => 'test-server-key']);
    $status = [
        'order_id' => $payment->order_id,
        'status_code' => '200',
        'gross_amount' => '4500000.00',
        'transaction_status' => 'pending',
    ];
    $status['signature_key'] = hash('sha512', $status['order_id'].$status['status_code'].$status['gross_amount'].'test-server-key');
    Http::fake([
        'api.sandbox.midtrans.com/v2/*/status' => Http::response($status),
    ]);

    $this->actingAs($tenant)->get(route('bookings.mine', [
        'order_id' => $payment->order_id,
        'status_code' => '200',
        'transaction_status' => 'settlement',
    ]))->assertRedirect(route('bookings.mine'))
        ->assertSessionHas('payment_status', 'Midtrans masih memproses pembayaran. Status akan diperbarui setelah terkonfirmasi.');

    expect($payment->fresh()->status)->toBe('pending');
});

test('a booking without confirmed payment cannot submit a review', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $tenant = User::factory()->create(['role' => 'tenant']);
    $room = createMarketplaceRoom(['owner_id' => $owner->id]);
    $booking = Booking::create([
        'user_id' => $tenant->id,
        'name' => $tenant->name,
        'email' => $tenant->email,
        'phone' => '08123456789',
        'duration' => '3 months',
        'room_id' => $room->id,
    ]);
    Payment::create([
        'booking_id' => $booking->id,
        'owner_id' => $owner->id,
        'order_id' => 'SKOS-UNPAID-REVIEW',
        'gross_amount' => 4500000,
        'status' => 'pending',
    ]);

    $this->actingAs($tenant)->post(route('rooms.reviews.store', $room), [
        'rating' => 5,
        'environment_rating' => 5,
        'comment' => 'Belum lunas',
    ])->assertForbidden();

    $this->assertDatabaseCount('room_reviews', 0);
});

test('a tenant cannot refresh another tenant payment status', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $tenant = User::factory()->create(['role' => 'tenant']);
    $otherTenant = User::factory()->create(['role' => 'tenant']);
    $room = createMarketplaceRoom(['owner_id' => $owner->id]);
    $booking = Booking::create([
        'user_id' => $otherTenant->id,
        'name' => $otherTenant->name,
        'email' => $otherTenant->email,
        'phone' => '08123456789',
        'duration' => '3 months',
        'room_id' => $room->id,
    ]);
    $payment = Payment::create([
        'booking_id' => $booking->id,
        'owner_id' => $owner->id,
        'order_id' => 'SKOS-PRIVATE-RETURN',
        'gross_amount' => 4500000,
        'status' => 'pending',
    ]);
    Profile::create([
        'name' => 'S-Kos',
        'slogan' => 'Kos nyaman',
        'description' => 'Deskripsi',
        'story' => 'Cerita',
        'logo_path' => 'logo.png',
        'photo_path' => 'photo.png',
    ]);
    Http::fake();

    $this->actingAs($tenant)->get(route('bookings.mine', ['order_id' => $payment->order_id]))->assertNotFound();

    Http::assertNothingSent();
});

test('a Midtrans status API failure is shown without changing the pending payment', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $tenant = User::factory()->create(['role' => 'tenant']);
    $room = createMarketplaceRoom(['owner_id' => $owner->id]);
    $booking = Booking::create([
        'user_id' => $tenant->id,
        'name' => $tenant->name,
        'email' => $tenant->email,
        'phone' => '08123456789',
        'duration' => '3 months',
        'room_id' => $room->id,
    ]);
    $payment = Payment::create([
        'booking_id' => $booking->id,
        'owner_id' => $owner->id,
        'order_id' => 'SKOS-STATUS-ERROR',
        'gross_amount' => 4500000,
        'status' => 'pending',
    ]);
    config(['services.midtrans.server_key' => 'test-server-key']);
    Http::fake([
        'api.sandbox.midtrans.com/v2/*/status' => Http::response(['message' => 'Unavailable'], 503),
    ]);

    $this->actingAs($tenant)->get(route('bookings.mine', ['order_id' => $payment->order_id]))
        ->assertRedirect(route('bookings.mine'))
        ->assertSessionHasErrors([
            'payment' => 'Status pembayaran belum dapat diperiksa ke Midtrans. Silakan muat ulang beberapa saat lagi.',
        ]);

    expect($payment->fresh()->status)->toBe('pending');
});

test('Midtrans webhook rejects invalid signatures and mismatched amounts', function () {
    $payment = Payment::create([
        'order_id' => 'SKOS-INVALID-ORDER',
        'gross_amount' => 90000,
        'status' => 'pending',
    ]);
    config(['services.midtrans.server_key' => 'test-server-key']);
    $payload = [
        'order_id' => $payment->order_id,
        'status_code' => '200',
        'gross_amount' => '90000.00',
        'transaction_status' => 'settlement',
        'signature_key' => str_repeat('0', 128),
    ];

    $this->postJson(route('midtrans.notifications'), $payload)->assertForbidden();

    $payload['gross_amount'] = '90001.00';
    $payload['signature_key'] = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'test-server-key');
    $this->postJson(route('midtrans.notifications'), $payload)->assertUnprocessable();
    expect($payment->fresh()->status)->toBe('pending');
});

test('a failed Snap request can be retried without losing the transaction history', function () {
    $tenant = User::factory()->create(['role' => 'tenant']);
    $room = createMarketplaceRoom();
    config(['services.midtrans.server_key' => 'test-server-key']);
    Http::fake([
        'app.sandbox.midtrans.com/snap/v1/transactions' => Http::sequence()
            ->push(['error_messages' => ['Temporary failure']], 500)
            ->push([
                'token' => 'snap-retry-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-retry-token',
            ], 201),
    ]);

    $this->actingAs($tenant)->post(route('bookings.customer.store'), [
        'room_id' => $room->id,
        'phone' => '08123456789',
        'duration' => '3 months',
    ])->assertRedirect(route('bookings.mine'))->assertSessionHasErrors('payment');

    $booking = Booking::firstOrFail();
    expect($booking->payments()->firstOrFail()->status)->toBe('failed');

    $this->actingAs($tenant)->post(route('bookings.checkout', $booking))
        ->assertRedirect('https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-retry-token');

    expect($booking->payments()->count())->toBe(2)
        ->and($booking->payments()->latest('id')->firstOrFail()->status)->toBe('pending');
});

test('an unauthorized Midtrans key gives actionable checkout feedback', function () {
    $tenant = User::factory()->create(['role' => 'tenant']);
    $room = createMarketplaceRoom();
    config(['services.midtrans.server_key' => 'invalid-test-key']);
    Http::fake([
        'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
            'error_messages' => ['Access denied due to unauthorized'],
        ], 401),
    ]);

    $this->actingAs($tenant)->post(route('bookings.customer.store'), [
        'room_id' => $room->id,
        'phone' => '08123456789',
        'duration' => '3 months',
    ])->assertRedirect(route('bookings.mine'))
        ->assertSessionHasErrors([
            'payment' => 'Midtrans menolak Server Key (401). Periksa MIDTRANS_SERVER_KEY dan pastikan key Sandbox dipakai saat MIDTRANS_IS_PRODUCTION=false.',
        ]);
});

test('owners can withdraw settled earnings and admin can mark the manual transfer paid', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $tenant = User::factory()->create(['role' => 'tenant']);
    $room = createMarketplaceRoom(['owner_id' => $owner->id]);
    $booking = Booking::create([
        'user_id' => $tenant->id,
        'name' => $tenant->name,
        'email' => $tenant->email,
        'phone' => '08123456789',
        'duration' => '3 months',
        'room_id' => $room->id,
    ]);
    Payment::create([
        'booking_id' => $booking->id,
        'owner_id' => $owner->id,
        'order_id' => 'SKOS-PAID-ORDER',
        'gross_amount' => 500000,
        'status' => 'paid',
        'paid_at' => now(),
    ]);

    $this->actingAs($owner)->post(route('owner.withdrawals.store'), [
        'amount' => 300000,
        'bank_name' => 'Bank Contoh',
        'account_name' => 'Pemilik Kos',
        'account_number' => '1234567890',
    ])->assertRedirect(route('owner.withdrawals.index'));

    $withdrawal = WithdrawalRequest::firstOrFail();
    expect($withdrawal->account_number)->toBe('1234567890')
        ->and($withdrawal->status)->toBe('pending');
    $this->assertDatabaseMissing('withdrawal_requests', ['account_number' => '1234567890']);

    $this->actingAs($owner)->post(route('owner.withdrawals.store'), [
        'amount' => 300000,
        'bank_name' => 'Bank Contoh',
        'account_name' => 'Pemilik Kos',
        'account_number' => '1234567890',
    ])->assertSessionHasErrors('amount');

    Profile::create([
        'name' => 'S-Kos',
        'slogan' => 'Kos nyaman',
        'description' => 'Deskripsi',
        'story' => 'Cerita',
        'logo_path' => 'logo.png',
        'photo_path' => 'photo.png',
    ]);
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->get(route('admin.payments.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.withdrawals.index'))->assertOk()->assertSee('Bank Contoh');
    $this->actingAs($admin)->patch(route('admin.withdrawals.update', $withdrawal), [
        'status' => 'paid',
        'transfer_reference' => 'BANK-TRANSFER-001',
    ])->assertRedirect(route('admin.withdrawals.index'));

    expect($withdrawal->fresh()->status)->toBe('paid')
        ->and($withdrawal->fresh()->transfer_reference)->toBe('BANK-TRANSFER-001');
});

test('a user without a booking cannot review a room', function () {
    $tenant = User::factory()->create(['role' => 'tenant']);
    $room = createMarketplaceRoom();

    $this->actingAs($tenant)->post(route('rooms.reviews.store', $room), [
        'rating' => 4,
        'environment_rating' => 4,
        'comment' => 'Review tanpa booking.',
    ])->assertForbidden();

    $this->assertDatabaseCount('room_reviews', 0);
});

test('listing names can repeat in different cities', function () {
    createMarketplaceRoom();

    $room = createMarketplaceRoom([
        'name' => 'Kos Nyaman',
        'slug' => 'kos-nyaman-jakarta',
        'city' => 'Jakarta',
    ]);

    expect($room->name)->toBe('Kos Nyaman')
        ->and(Room::where('name', 'Kos Nyaman')->count())->toBe(2);
});

test('owners can register a listing and manage only their own listings', function () {
    Storage::fake('public');
    $owner = User::factory()->create(['role' => 'owner']);
    $otherOwnerRoom = createMarketplaceRoom();

    $this->actingAs($owner)->post(route('owner.rooms.store'), [
        'name' => 'Kos Pelangi',
        'city' => 'Yogyakarta',
        'address' => 'Jl. Kaliurang No. 2',
        'price' => 1200000,
        'size' => '3x3',
        'status' => 'available',
        'description' => 'Dekat kampus',
        'cover_image' => UploadedFile::fake()->image('kos.jpg'),
    ])->assertRedirect(route('owner.rooms.index'));

    $this->assertDatabaseHas('rooms', [
        'name' => 'Kos Pelangi',
        'city' => 'Yogyakarta',
        'owner_id' => $owner->id,
        'slug' => 'kos-pelangi-yogyakarta',
    ]);

    Profile::create([
        'name' => 'S-Kos',
        'slogan' => 'Kos nyaman',
        'description' => 'Deskripsi',
        'story' => 'Cerita',
        'logo_path' => 'logo.png',
        'photo_path' => 'photo.png',
    ]);

    $this->actingAs($owner)->get(route('owner.rooms.index'))
        ->assertOk()
        ->assertSee('Kos Pelangi');
    $this->actingAs($owner)->get(route('owner.rooms.create'))->assertOk();
    $this->actingAs($owner)->get(route('owner.bookings.index'))->assertOk();

    $this->actingAs($owner)->post(route('owner.facilities.store'), [
        'room_id' => Room::where('owner_id', $owner->id)->firstOrFail()->id,
        'name' => 'AC',
        'categories' => 'AC',
        'description' => 'Pendingin ruangan',
    ])->assertRedirect(route('owner.facilities.index'));
    $facility = Facility::where('name', 'AC')->firstOrFail();
    $this->actingAs($owner)->get(route('owner.facilities.index'))->assertOk()->assertSee('AC');
    $this->actingAs($owner)->get(route('owner.facilities.edit', $facility))->assertOk();
    $this->actingAs($owner)->post(route('owner.facilities.store'), [
        'room_id' => $otherOwnerRoom->id,
        'name' => 'Fasilitas pihak lain',
        'categories' => 'AC',
        'description' => 'Tidak boleh dibuat',
    ])->assertSessionHasErrors('room_id');
    $this->actingAs($owner)->get(route('owner.facilities.edit', Facility::create([
        'room_id' => $otherOwnerRoom->id,
        'name' => 'Privat',
        'categories' => 'AC',
        'description' => 'Milik owner lain',
    ])))->assertNotFound();
    $this->actingAs($owner)->get(route('owner.withdrawals.index'))->assertOk();
    $this->actingAs($owner)->get(route('owner.rooms.edit', $otherOwnerRoom->id))->assertNotFound();
});

test('registration allows a user to choose the tenant or owner account type', function () {
    $this->post(route('register.store'), [
        'name' => 'Pemilik Kos',
        'email' => 'owner@example.test',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => 'owner',
    ])->assertRedirect(route('owner.dashboard'));

    $this->assertDatabaseHas('users', [
        'email' => 'owner@example.test',
        'role' => 'owner',
    ]);
});

test('owner and tenant accounts cannot access each others private dashboards', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $tenant = User::factory()->create(['role' => 'tenant']);

    $this->actingAs($tenant)->get(route('owner.rooms.index'))->assertForbidden();
    $this->actingAs($owner)->get(route('admin.dashboard'))->assertForbidden();
});

test('owners can publish isolated storefronts and only receive their own inquiries', function () {
    Profile::create([
        'name' => 'S-Kos',
        'slogan' => 'Marketplace kos',
        'description' => 'Platform',
        'story' => 'Tentang platform',
        'logo_path' => 'logo.png',
        'photo_path' => 'photo.png',
    ]);
    $owner = User::factory()->create(['role' => 'owner']);
    $otherOwner = User::factory()->create(['role' => 'owner']);
    $room = createMarketplaceRoom(['owner_id' => $owner->id]);
    $otherRoom = createMarketplaceRoom([
        'owner_id' => $otherOwner->id,
        'slug' => 'kos-owner-lain',
        'name' => 'Kos Owner Lain',
    ]);

    $this->actingAs($owner)->get(route('owner.dashboard'))->assertOk()->assertSee('Dashboard pemilik');
    $this->actingAs($owner)->get(route('owner.profile.edit'))->assertOk();
    $ownerProfile = $owner->ownerProfile()->firstOrFail();
    $this->actingAs($owner)->put(route('owner.profile.update'), [
        'business_name' => 'Kos Pelangi',
        'slug' => 'kos-pelangi-owner',
        'tagline' => 'Hunian nyaman',
        'description' => 'Kos keluarga dekat kampus.',
        'story' => 'Dikelola langsung oleh pemilik.',
        'contact_email' => 'owner@example.test',
        'phone' => '08123456789',
    ])->assertRedirect(route('owner.profile.edit'));

    $this->get(route('owners.show', 'kos-pelangi-owner'))
        ->assertOk()
        ->assertSee('Kos Pelangi')
        ->assertSee($room->name)
        ->assertDontSee($otherRoom->name);

    $this->post(route('messages.room.store', $room), [
        'name' => 'Calon Penyewa',
        'email' => 'tenant@example.test',
        'phone' => '08123456789',
        'subject' => 'Tanya kamar',
        'message' => 'Apakah masih tersedia?',
    ])->assertRedirect(route('rooms.show', $room->slug));

    $message = \App\Models\ContactMessage::where('subject', 'Tanya kamar')->firstOrFail();
    expect($message->owner_id)->toBe($owner->id)
        ->and($message->room_id)->toBe($room->id);

    $this->actingAs($owner)->get(route('owner.messages.index'))
        ->assertOk()
        ->assertSee('Tanya kamar')
        ->assertSee($room->name);
    $this->actingAs($otherOwner)->get(route('owner.messages.index'))
        ->assertOk()
        ->assertDontSee('Tanya kamar');
    $this->actingAs($otherOwner)->get(route('owner.messages.show', $message))->assertNotFound();

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->get(route('admin.messages.index'))->assertOk()->assertDontSee('Tanya kamar');
    $this->actingAs($admin)->get(route('admin.messages.show', $message))->assertNotFound();

    $this->get(route('home'))->assertOk()->assertSee('Marketplace kos Indonesia');

    expect($ownerProfile->fresh()->business_name)->toBe('Kos Pelangi');
});

test('room details show its submitted address and review summary', function () {
    Profile::create([
        'name' => 'S-Kos',
        'slogan' => 'Kos nyaman',
        'description' => 'Deskripsi',
        'story' => 'Cerita',
        'logo_path' => 'logo.png',
        'photo_path' => 'photo.png',
    ]);
    $room = createMarketplaceRoom();

    $this->get(route('rooms.show', $room->slug))
        ->assertOk()
        ->assertSee('Jl. Merdeka No. 1')
        ->assertSee('Bandung');
});


function createSkosProfile(): Profile
{
    return Profile::create([
        'name' => 'S-Kos',
        'slogan' => 'Kos nyaman',
        'description' => 'Deskripsi',
        'story' => 'Cerita',
        'logo_path' => 'logo.png',
        'photo_path' => 'photo.png',
    ]);
}

test('public listing can be filtered by price, city, facility, status and verification', function () {
    createSkosProfile();
    $cheap = createMarketplaceRoom(['name' => 'Kos Murah', 'slug' => 'kos-murah', 'price' => 800000, 'city' => 'Bandung']);
    $mid = createMarketplaceRoom(['name' => 'Kos Menengah', 'slug' => 'kos-menengah', 'price' => 1500000, 'city' => 'Bandung']);
    $far = createMarketplaceRoom(['name' => 'Kos Jogja', 'slug' => 'kos-jogja', 'price' => 1200000, 'city' => 'Yogyakarta', 'status' => 'occupied']);
    $mid->forceFill(['is_verified' => true, 'verified_at' => now()])->save();
    Facility::create(['room_id' => $mid->id, 'name' => 'AC', 'categories' => 'Kamar', 'description' => 'AC dalam kamar']);

    $this->get(route('rooms.index', ['max_price' => 1000000]))
        ->assertOk()->assertSee('Kos Murah')->assertDontSee('Kos Menengah')->assertDontSee('Kos Jogja');

    $this->get(route('rooms.index', ['min_price' => 1000000, 'city' => 'Bandung']))
        ->assertOk()->assertSee('Kos Menengah')->assertDontSee('Kos Murah')->assertDontSee('Kos Jogja');

    $this->get(route('rooms.index', ['facility' => 'AC']))
        ->assertOk()->assertSee('Kos Menengah')->assertDontSee('Kos Murah');

    $this->get(route('rooms.index', ['status' => 'occupied']))
        ->assertOk()->assertSee('Kos Jogja')->assertDontSee('Kos Murah');

    $this->get(route('rooms.index', ['verified' => 1]))
        ->assertOk()->assertSee('Kos Menengah')->assertSee('Terverifikasi')->assertDontSee('Kos Murah');

    $this->get(route('rooms.index', ['sort' => 'price_asc']))
        ->assertOk()->assertSeeInOrder(['Kos Murah', 'Kos Jogja', 'Kos Menengah']);

    $this->get(route('rooms.index', ['status' => 'bukan-status']))->assertSessionHasErrors('status');
});

test('only an admin can verify a listing and the badge is shown publicly', function () {
    createSkosProfile();
    $owner = User::factory()->create(['role' => 'owner']);
    $admin = User::factory()->create(['role' => 'admin']);
    $room = createMarketplaceRoom(['owner_id' => $owner->id]);

    $this->actingAs($owner)->patch(route('admin.rooms.verify', $room->id))->assertForbidden();
    expect($room->fresh()->is_verified)->toBeFalse();

    $this->actingAs($admin)->patch(route('admin.rooms.verify', $room->id))->assertRedirect();
    expect($room->fresh()->is_verified)->toBeTrue()
        ->and($room->fresh()->verified_by)->toBe($admin->id)
        ->and($room->fresh()->verified_at)->not->toBeNull();

    $this->get(route('rooms.show', $room->slug))->assertOk()->assertSee('Terverifikasi');

    $this->actingAs($admin)->patch(route('admin.rooms.verify', $room->id))->assertRedirect();
    expect($room->fresh()->is_verified)->toBeFalse()->and($room->fresh()->verified_at)->toBeNull();
});

test('an owner cannot verify their own listing through the edit form', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $room = createMarketplaceRoom(['owner_id' => $owner->id]);

    $this->actingAs($owner)->put(route('owner.rooms.update', $room->id), [
        'name' => $room->name,
        'price' => $room->price,
        'size' => $room->size,
        'city' => $room->city,
        'address' => $room->address,
        'status' => 'available',
        'description' => $room->description,
        'is_verified' => 1,
    ])->assertRedirect(route('owner.rooms.index'));

    expect($room->fresh()->is_verified)->toBeFalse();
});

test('verification is revoked when an owner changes the verified location', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $room = createMarketplaceRoom(['owner_id' => $owner->id]);
    $room->forceFill(['is_verified' => true, 'verified_at' => now()])->save();

    $payload = [
        'name' => $room->name,
        'price' => 1600000,
        'size' => $room->size,
        'city' => $room->city,
        'address' => $room->address,
        'status' => 'available',
        'description' => $room->description,
    ];

    // Mengubah harga saja tidak mencabut verifikasi.
    $this->actingAs($owner)->put(route('owner.rooms.update', $room->id), $payload)->assertRedirect();
    expect($room->fresh()->is_verified)->toBeTrue();

    // Mengubah alamat mencabut verifikasi.
    $this->actingAs($owner)->put(route('owner.rooms.update', $room->id), [...$payload, 'address' => 'Jl. Baru No. 9'])->assertRedirect();
    expect($room->fresh()->is_verified)->toBeFalse()->and($room->fresh()->verified_by)->toBeNull();
});

test('commission is split from the booking amount and owners can only withdraw their net share', function () {
    config(['skos.commission_rate' => 0.05]);

    expect(Payment::splitAmount(4500000))->toBe(['platform_fee' => 225000, 'owner_amount' => 4275000]);

    config(['skos.commission_rate' => 0]);
    expect(Payment::splitAmount(1000000))->toBe(['platform_fee' => 0, 'owner_amount' => 1000000]);

    $owner = User::factory()->create(['role' => 'owner']);
    $tenant = User::factory()->create(['role' => 'tenant']);
    $room = createMarketplaceRoom(['owner_id' => $owner->id]);
    $booking = Booking::create([
        'user_id' => $tenant->id,
        'name' => $tenant->name,
        'email' => $tenant->email,
        'phone' => '08123456789',
        'duration' => '3 months',
        'room_id' => $room->id,
    ]);
    Payment::create([
        'booking_id' => $booking->id,
        'owner_id' => $owner->id,
        'order_id' => 'SKOS-COMMISSION-1',
        'gross_amount' => 1000000,
        'platform_fee' => 50000,
        'owner_amount' => 950000,
        'status' => 'paid',
        'paid_at' => now(),
    ]);

    // Saldo bersih 950.000, sehingga penarikan 960.000 ditolak.
    $this->actingAs($owner)->post(route('owner.withdrawals.store'), [
        'amount' => 960000,
        'bank_name' => 'Bank Contoh',
        'account_name' => 'Pemilik Kos',
        'account_number' => '1234567890',
    ])->assertSessionHasErrors('amount');

    $this->actingAs($owner)->post(route('owner.withdrawals.store'), [
        'amount' => 950000,
        'bank_name' => 'Bank Contoh',
        'account_name' => 'Pemilik Kos',
        'account_number' => '1234567890',
    ])->assertRedirect(route('owner.withdrawals.index'));
});
