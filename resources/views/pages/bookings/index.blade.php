@extends('layouts.app')

@section('content')
    <div class="container py-5">
        <h1 class="h2 fw-bold mb-4">Booking saya</h1>
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if ($errors->has('payment'))
            <div class="alert alert-danger">{{ $errors->first('payment') }}</div>
        @endif
        @if ($errors->has('review'))
            <div class="alert alert-warning">{{ $errors->first('review') }}</div>
        @endif
        @if (session('payment_status'))
            <div class="alert alert-info">{{ session('payment_status') }}</div>
        @endif

        <div class="row g-3">
            @forelse ($bookings as $booking)
                <div class="col-md-6">
                    <article class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <h2 class="h5 fw-bold">{{ $booking->room->name ?? 'Listing tidak tersedia' }}</h2>
                            @if ($booking->room)
                                <p class="text-muted">{{ $booking->room->city }}</p>
                                <p><strong>Harga:</strong> Rp {{ number_format($booking->room->price, 0, ',', '.') }} / bulan</p>
                            @endif
                            <p><strong>Durasi:</strong> {{ $booking->duration }}</p>
                            <p><strong>Dikirim:</strong> {{ $booking->created_at->format('d M Y') }}</p>
                            @php($payment = $booking->payments->sortByDesc('id')->first())
                            @if ($payment)
                                <p><strong>Pembayaran:</strong>
                                    <span class="badge {{ $payment->status === 'paid' ? 'bg-success' : ($payment->status === 'pending' ? 'bg-warning text-dark' : 'bg-secondary') }}">
                                        {{ ucfirst($payment->status) }}
                                    </span>
                                </p>
                                <p><strong>Total:</strong> Rp {{ number_format($payment->gross_amount, 0, ',', '.') }}</p>
                                @if ($payment->status !== 'paid')
                                    <form action="{{ route('bookings.checkout', $booking) }}" method="POST">
                                        @csrf
                                        <button class="btn btn-primary">
                                            {{ $payment->status === 'pending' ? 'Lanjutkan pembayaran' : 'Coba bayar lagi' }}
                                        </button>
                                    </form>
                                @endif
                            @else
                                <p class="text-warning">Pembayaran belum dimulai.</p>
                                <form action="{{ route('bookings.checkout', $booking) }}" method="POST">
                                    @csrf
                                    <button class="btn btn-primary">Bayar sekarang</button>
                                </form>
                            @endif

                            @php($hasPaidBooking = $booking->payments->contains('status', 'paid'))
                            @php($review = $booking->room?->reviews->firstWhere('user_id', $booking->user_id))
                            @if ($hasPaidBooking && $booking->room && !$review)
                                <form action="{{ route('rooms.reviews.store', $booking->room) }}" method="POST" class="border-top mt-3 pt-3">
                                    @csrf
                                    <h3 class="h6 fw-bold">Bagikan pengalaman menginap</h3>
                                    <div class="row g-2">
                                        <div class="col-sm-6">
                                            <label class="form-label" for="room-rating-{{ $booking->id }}">Kondisi kamar</label>
                                            <select id="room-rating-{{ $booking->id }}" name="rating" class="form-select" required>
                                                <option value="">Pilih rating</option>
                                                @for ($rating = 5; $rating >= 1; $rating--)
                                                    <option value="{{ $rating }}">{{ $rating }} bintang</option>
                                                @endfor
                                            </select>
                                            @error('rating')<div class="text-danger small">{{ $message }}</div>@enderror
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label" for="environment-rating-{{ $booking->id }}">Lingkungan kos</label>
                                            <select id="environment-rating-{{ $booking->id }}" name="environment_rating" class="form-select" required>
                                                <option value="">Pilih rating</option>
                                                @for ($rating = 5; $rating >= 1; $rating--)
                                                    <option value="{{ $rating }}">{{ $rating }} bintang</option>
                                                @endfor
                                            </select>
                                            @error('environment_rating')<div class="text-danger small">{{ $message }}</div>@enderror
                                        </div>
                                    </div>
                                    <div class="mt-2">
                                        <label class="form-label" for="review-comment-{{ $booking->id }}">Ulasan</label>
                                        <textarea id="review-comment-{{ $booking->id }}" name="comment" class="form-control" rows="3" maxlength="2000" required></textarea>
                                        @error('comment')<div class="text-danger small">{{ $message }}</div>@enderror
                                    </div>
                                    <button class="btn btn-outline-primary btn-sm mt-2" type="submit">Kirim review</button>
                                </form>
                            @elseif ($review)
                                <p class="border-top mt-3 pt-3 mb-0 text-muted">
                                    Review Anda: kamar {{ $review->rating }}/5, lingkungan kos {{ $review->environment_rating ?? '-' }}/5.
                                </p>
                            @endif
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12">
                    <div class="alert alert-info">Anda belum memiliki booking. <a href="{{ route('rooms.index') }}">Cari kos</a>.</div>
                </div>
            @endforelse
        </div>
    </div>
@endsection
