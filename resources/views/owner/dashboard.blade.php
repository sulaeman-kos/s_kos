@extends('layouts.admin')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Dashboard pemilik</h1>
            <p class="text-muted mb-0">Ringkasan listing dan aktivitas kos Anda.</p>
        </div>
        <a href="{{ route('owner.profile.edit') }}" class="btn btn-outline-primary">Lengkapi profil bisnis</a>
    </div>

    <div class="row g-3 mb-4">
        @foreach (['listings' => 'Total listing', 'available' => 'Listing tersedia', 'bookings' => 'Booking', 'paid' => 'Transaksi lunas', 'messages' => 'Pesan masuk'] as $key => $label)
            <div class="col-sm-6 col-xl">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="text-muted small">{{ $label }}</div>
                        <div class="fs-3 fw-bold">{{ $stats[$key] }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-4">
        <section class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 fw-bold mb-0">Booking terbaru</h2>
                        <a href="{{ route('owner.bookings.index') }}">Lihat semua</a>
                    </div>
                    @forelse ($recentBookings as $booking)
                        <div class="border-top py-3">
                            <strong>{{ $booking->room?->name ?? 'Listing dihapus' }}</strong>
                            <span class="badge bg-light text-dark">{{ ucfirst($booking->payments->sortByDesc('id')->first()?->status ?? 'belum dibayar') }}</span>
                            <div class="small text-muted">{{ $booking->name }} · {{ $booking->created_at->format('d M Y') }}</div>
                        </div>
                    @empty
                        <p class="text-muted mb-0">Belum ada booking.</p>
                    @endforelse
                </div>
            </div>
        </section>
        <section class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 fw-bold mb-0">Review terbaru</h2>
                        <a href="{{ route('owner.rooms.index') }}">Kelola kos</a>
                    </div>
                    @forelse ($recentReviews as $review)
                        <div class="border-top py-3">
                            <strong>{{ $review->room?->name }}</strong>
                            <div class="small text-warning">Kamar {{ $review->rating }}/5 · Lingkungan {{ $review->environment_rating ?? '-' }}/5</div>
                            <p class="small mb-1">{{ \Illuminate\Support\Str::limit($review->comment, 120) }}</p>
                            <small class="text-muted">{{ $review->user?->name }}</small>
                        </div>
                    @empty
                        <p class="text-muted mb-0">Belum ada review.</p>
                    @endforelse
                </div>
            </div>
        </section>
    </div>
@endsection
