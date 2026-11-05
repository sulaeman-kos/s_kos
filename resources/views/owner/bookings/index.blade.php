@extends('layouts.admin')

@section('content')
    <div class="container mt-4">
        <h1 class="h3 fw-bold mb-4">Permintaan booking untuk listing saya</h1>

        <div class="row g-3">
            @forelse ($bookings as $booking)
                <div class="col-md-6">
                    <article class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <h2 class="h5 fw-bold">{{ $booking->room->name }}</h2>
                            <p class="text-muted">{{ $booking->room->city }}</p>
                            <p><strong>Calon penyewa:</strong> {{ $booking->name }}</p>
                            <p><strong>Email:</strong> {{ $booking->email }}</p>
                            <p><strong>Telepon:</strong> {{ $booking->phone }}</p>
                            <p><strong>Durasi:</strong> {{ $booking->duration }}</p>
                            @php($payment = $booking->payments->sortByDesc('id')->first())
                            <p><strong>Status pembayaran:</strong> {{ ucfirst($payment->status ?? 'belum dibayar') }}</p>
                            @if ($payment?->paid_at)
                                <p><strong>Dibayar:</strong> {{ $payment->paid_at->format('d M Y H:i') }}</p>
                            @endif
                            <p class="mb-0"><strong>Dikirim:</strong> {{ $booking->created_at->format('d M Y') }}</p>
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12">
                    <div class="alert alert-info">Belum ada permintaan booking untuk listing Anda.</div>
                </div>
            @endforelse
        </div>
    </div>
@endsection
