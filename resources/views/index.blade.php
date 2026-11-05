@extends('layouts.app')

@section('content')
    <section class="bg-light py-5 py-lg-6">
        <div class="container py-lg-5">
            <div class="row align-items-center g-5">
                <div class="col-lg-7">
                    <span class="badge rounded-pill bg-primary-subtle text-primary mb-3">Marketplace kos Indonesia</span>
                    <h1 class="display-4 fw-bold mb-3">Temukan kos yang pas, <span class="text-primary">di mana pun Anda berada.</span></h1>
                    <p class="lead text-secondary mb-4">Bandingkan kos dari berbagai pemilik, lihat fasilitas dan ulasan penghuni, lalu booking secara online.</p>
                    <form action="{{ route('rooms.index') }}" method="GET" class="row g-2">
                        <div class="col-sm">
                            <label for="home-search" class="visually-hidden">Cari berdasarkan kota, nama kos, atau alamat</label>
                            <input id="home-search" type="search" name="search" class="form-control form-control-lg" placeholder="Cari kota, nama kos, atau alamat">
                        </div>
                        <div class="col-sm-auto">
                            <button type="submit" class="btn btn-primary btn-lg w-100">Cari kos</button>
                        </div>
                    </form>
                    <div class="d-flex flex-wrap gap-4 mt-4 text-secondary small">
                        <span><strong class="text-dark">{{ number_format($roomCount) }}</strong> kos tersedia</span>
                        <span><strong class="text-dark">{{ number_format($ownerCount) }}</strong> pemilik bergabung</span>
                        <span>Booking dan pembayaran online</span>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="card border-0 shadow-lg rounded-4 p-4">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 52px; height: 52px">
                                <i class="bi bi-house-heart fs-4"></i>
                            </div>
                            <div>
                                <h2 class="h5 fw-bold mb-1">Punya kos?</h2>
                                <p class="text-muted mb-0 small">Jangkau calon penyewa dari berbagai daerah.</p>
                            </div>
                        </div>
                        <ul class="list-unstyled text-secondary mb-4">
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i>Kelola listing dan fasilitas kos</li>
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i>Pantau booking, transaksi, dan review</li>
                            <li><i class="bi bi-check-circle-fill text-success me-2"></i>Terima pesan langsung dari calon penyewa</li>
                        </ul>
                        <a href="{{ route('register', ['role' => 'owner']) }}" class="btn btn-outline-primary">Daftar sebagai pemilik kos</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="container py-5 py-lg-6">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <h2 class="h2 fw-bold mb-2">Kos yang tersedia</h2>
                <p class="text-muted mb-0">Pilihan listing terbaru dari pemilik kos di marketplace.</p>
            </div>
            <a href="{{ route('rooms.index') }}" class="btn btn-outline-primary">Jelajahi semua kos</a>
        </div>

        <div class="row g-4">
            @forelse ($featuredRooms as $room)
                <div class="col-md-6 col-xl-4">
                    <article class="card h-100 border-0 shadow-sm overflow-hidden">
                        <a href="{{ route('rooms.show', $room->slug) }}" class="text-decoration-none">
                            <img src="{{ $room->cover_image ? Storage::url($room->cover_image) : asset('images/room-placeholder.jpg') }}"
                                class="card-img-top" alt="{{ $room->name }}" style="height: 220px; object-fit: cover">
                        </a>
                        <div class="card-body d-flex flex-column p-4">
                            <div class="d-flex justify-content-between gap-2">
                                <h3 class="h5 fw-bold mb-1"><a href="{{ route('rooms.show', $room->slug) }}" class="text-dark text-decoration-none">{{ $room->name }}</a></h3>
                                <span class="badge bg-success align-self-start">Tersedia</span>
                            </div>
                            <p class="text-muted small mb-2"><i class="bi bi-geo-alt me-1"></i>{{ $room->city }}</p>
                            <p class="small text-muted mb-3">
                                Oleh
                                @if ($room->owner?->ownerProfile)
                                    <a href="{{ route('owners.show', $room->owner->ownerProfile->slug) }}" class="text-decoration-none">{{ $room->owner->ownerProfile->business_name }}</a>
                                @else
                                    {{ $room->owner?->name ?? 'Pemilik kos' }}
                                @endif
                            </p>
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                @foreach ($room->facilities->take(3) as $facility)
                                    <span class="badge bg-light text-dark">{{ $facility->name }}</span>
                                @endforeach
                            </div>
                            <div class="mt-auto d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-bold text-primary">Rp {{ number_format($room->price, 0, ',', '.') }}<small class="text-muted fw-normal">/bulan</small></div>
                                    <small class="text-muted">Kamar {{ number_format($room->reviews_avg_rating ?? 0, 1) }} · Kos {{ number_format($room->reviews_avg_environment_rating ?? 0, 1) }}</small>
                                </div>
                                <a href="{{ route('rooms.show', $room->slug) }}" class="btn btn-sm btn-primary">Detail</a>
                            </div>
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12">
                    <div class="alert alert-info mb-0">Belum ada kos tersedia. Pemilik kos dapat <a href="{{ route('register', ['role' => 'owner']) }}">mendaftarkan listing pertama</a>.</div>
                </div>
            @endforelse
        </div>
    </section>

    <section class="bg-light py-5">
        <div class="container">
            <div class="text-center mb-4">
                <h2 class="h2 fw-bold">Cari dan booking dengan lebih mudah</h2>
                <p class="text-muted">Satu platform untuk penyewa dan pemilik kos.</p>
            </div>
            <div class="row g-3">
                @foreach ([
                    ['icon' => 'search', 'title' => 'Temukan kos', 'text' => 'Cari listing lintas kota, bandingkan fasilitas, harga, dan ulasan.'],
                    ['icon' => 'credit-card', 'title' => 'Booking dengan aman', 'text' => 'Daftar, pilih durasi sewa, dan bayar melalui checkout Midtrans.'],
                    ['icon' => 'chat-square-text', 'title' => 'Terhubung langsung', 'text' => 'Hubungi pemilik kos dan bagikan review setelah pembayaran berhasil.'],
                ] as $step)
                    <div class="col-md-4">
                        <article class="card border-0 h-100 p-3">
                            <div class="card-body">
                                <i class="bi bi-{{ $step['icon'] }} fs-2 text-primary"></i>
                                <h3 class="h5 fw-bold mt-3">{{ $step['title'] }}</h3>
                                <p class="text-muted mb-0">{{ $step['text'] }}</p>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
