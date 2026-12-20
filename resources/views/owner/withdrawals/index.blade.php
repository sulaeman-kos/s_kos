@extends('layouts.admin')

@section('content')
    <div class="container mt-4">
        <h1 class="h3 fw-bold mb-4">Saldo & penarikan</h1>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6"><p class="text-muted mb-1">Penghasilan bersih (setelah komisi S'Kos)</p><p class="h4 fw-bold">Rp {{ number_format($earned, 0, ',', '.') }}</p></div>
                    <div class="col-md-6"><p class="text-muted mb-1">Saldo yang dapat ditarik</p><p class="h4 fw-bold text-success">Rp {{ number_format($availableBalance, 0, ',', '.') }}</p></div>
                </div>
                <p class="small text-muted mb-0">Permintaan penarikan akan diperiksa dan dibayarkan manual oleh admin. Rekening disimpan terenkripsi.</p>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <h2 class="h5 fw-bold">Ajukan penarikan</h2>
                <form action="{{ route('owner.withdrawals.store') }}" method="POST">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="amount" class="form-label">Jumlah (minimal Rp 10.000)</label>
                            <input id="amount" name="amount" type="number" min="10000" max="{{ $availableBalance }}" value="{{ old('amount') }}" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label for="bank_name" class="form-label">Nama bank</label>
                            <input id="bank_name" name="bank_name" value="{{ old('bank_name') }}" class="form-control" maxlength="120" required>
                        </div>
                        <div class="col-md-6">
                            <label for="account_name" class="form-label">Nama pemilik rekening</label>
                            <input id="account_name" name="account_name" value="{{ old('account_name') }}" class="form-control" maxlength="160" required>
                        </div>
                        <div class="col-md-6">
                            <label for="account_number" class="form-label">Nomor rekening</label>
                            <input id="account_number" name="account_number" value="{{ old('account_number') }}" class="form-control" maxlength="80" required>
                        </div>
                        <div class="col-12"><button class="btn btn-primary" @disabled($availableBalance < 10000)>Kirim permintaan</button></div>
                    </div>
                </form>
            </div>
        </div>

        <h2 class="h5 fw-bold mb-3">Riwayat permintaan</h2>
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead><tr><th>Tanggal</th><th>Jumlah</th><th>Status</th><th>Referensi transfer</th><th>Catatan admin</th></tr></thead>
                <tbody>
                    @forelse ($requests as $withdrawal)
                        <tr>
                            <td>{{ $withdrawal->created_at->format('d M Y H:i') }}</td>
                            <td>Rp {{ number_format($withdrawal->amount, 0, ',', '.') }}</td>
                            <td>{{ ucfirst($withdrawal->status) }}</td>
                            <td>{{ $withdrawal->transfer_reference ?? '—' }}</td>
                            <td>{{ $withdrawal->admin_note ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">Belum ada permintaan penarikan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
