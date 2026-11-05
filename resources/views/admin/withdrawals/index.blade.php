@extends('layouts.admin')

@section('content')
    <div class="container mt-4">
        <h1 class="h3 fw-bold mb-4">Permintaan penarikan owner</h1>
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <div class="row g-3">
            @forelse ($requests as $withdrawal)
                <div class="col-lg-6">
                    <article class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between gap-3">
                                <h2 class="h5 fw-bold">{{ $withdrawal->owner->name }}</h2>
                                <span class="badge {{ $withdrawal->status === 'pending' ? 'bg-warning text-dark' : ($withdrawal->status === 'paid' ? 'bg-success' : 'bg-secondary') }}">
                                    {{ ucfirst($withdrawal->status) }}
                                </span>
                            </div>
                            <p><strong>Jumlah:</strong> Rp {{ number_format($withdrawal->amount, 0, ',', '.') }}</p>
                            <p class="mb-1"><strong>Bank:</strong> {{ $withdrawal->bank_name }}</p>
                            <p class="mb-1"><strong>Pemilik rekening:</strong> {{ $withdrawal->account_name }}</p>
                            <p><strong>Nomor rekening:</strong> {{ $withdrawal->account_number }}</p>
                            <p class="text-muted small">Diajukan {{ $withdrawal->created_at->format('d M Y H:i') }}</p>

                            @if ($withdrawal->status === 'pending')
                                <form action="{{ route('admin.withdrawals.update', $withdrawal) }}" method="POST" class="border-top pt-3">
                                    @csrf
                                    @method('PATCH')
                                    <div class="mb-2">
                                        <label class="form-label" for="transfer_reference_{{ $withdrawal->id }}">Referensi transfer (wajib saat dibayar)</label>
                                        <input id="transfer_reference_{{ $withdrawal->id }}" name="transfer_reference" class="form-control" maxlength="255">
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label" for="admin_note_{{ $withdrawal->id }}">Catatan</label>
                                        <textarea id="admin_note_{{ $withdrawal->id }}" name="admin_note" class="form-control" rows="2"></textarea>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <button class="btn btn-success" name="status" value="paid">Tandai sudah ditransfer</button>
                                        <button class="btn btn-outline-danger" name="status" value="rejected">Tolak</button>
                                    </div>
                                </form>
                            @else
                                <p class="mb-0"><strong>Diproses:</strong> {{ $withdrawal->processed_at?->format('d M Y H:i') ?? '—' }}</p>
                                @if ($withdrawal->transfer_reference)
                                    <p class="mb-0"><strong>Referensi:</strong> {{ $withdrawal->transfer_reference }}</p>
                                @endif
                                @if ($withdrawal->admin_note)
                                    <p class="mb-0"><strong>Catatan:</strong> {{ $withdrawal->admin_note }}</p>
                                @endif
                            @endif
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12"><div class="alert alert-info">Belum ada permintaan penarikan.</div></div>
            @endforelse
        </div>
        {{ $requests->links() }}
    </div>
@endsection
