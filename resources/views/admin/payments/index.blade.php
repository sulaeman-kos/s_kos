@extends('layouts.admin')

@section('content')
    <div class="container mt-4">
        <h1 class="h3 fw-bold mb-4">Transaksi Midtrans</h1>

        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Order</th>
                        <th>Penyewa</th>
                        <th>Kos</th>
                        <th>Owner</th>
                        <th>Jumlah</th>
                        <th>Komisi S'Kos</th>
                        <th>Bagian Owner</th>
                        <th>Status</th>
                        <th>Metode</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td>{{ $payment->created_at->format('d M Y H:i') }}</td>
                            <td><code>{{ $payment->order_id }}</code></td>
                            <td>{{ $payment->booking?->name ?? 'Booking dihapus' }}</td>
                            <td>{{ $payment->booking?->room?->name ?? 'Listing dihapus' }}</td>
                            <td>{{ $payment->owner?->name ?? '—' }}</td>
                            <td>Rp {{ number_format($payment->gross_amount, 0, ',', '.') }}</td>
                            <td>Rp {{ number_format($payment->platform_fee ?? 0, 0, ',', '.') }}</td>
                            <td>Rp {{ number_format($payment->owner_amount ?? $payment->gross_amount, 0, ',', '.') }}</td>
                            <td>
                                <span class="badge {{ $payment->status === 'paid' ? 'bg-success' : ($payment->status === 'pending' ? 'bg-warning text-dark' : 'bg-secondary') }}">
                                    {{ ucfirst($payment->status) }}
                                </span>
                                @if ($payment->paid_at)
                                    <small class="d-block text-muted">{{ $payment->paid_at->format('d M Y H:i') }}</small>
                                @endif
                            </td>
                            <td>{{ $payment->payment_type ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center text-muted py-4">Belum ada transaksi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $payments->links() }}
    </div>
@endsection
