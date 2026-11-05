@extends('layouts.admin')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Pesan calon penyewa</h1>
            <p class="text-muted mb-0">Pesan listing Anda, terpisah dari owner lain.</p>
        </div>
    </div>
    @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Tanggal</th><th>Pengirim</th><th>Listing</th><th>Subjek</th><th></th></tr></thead>
                <tbody>
                    @forelse ($messages as $message)
                        <tr>
                            <td>{{ $message->created_at->format('d M Y H:i') }}</td>
                            <td>{{ $message->name }}<div class="small text-muted">{{ $message->email }}</div></td>
                            <td>{{ $message->room?->name ?? 'Profil owner' }}</td>
                            <td>{{ $message->subject }}</td>
                            <td><a class="btn btn-outline-primary btn-sm" href="{{ route('owner.messages.show', $message) }}">Baca</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada pesan masuk.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">{{ $messages->links() }}</div>
    </div>
@endsection
