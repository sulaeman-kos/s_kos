@extends('layouts.admin')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 fw-bold">Detail pesan</h1>
        <a href="{{ route('owner.messages.index') }}" class="btn btn-outline-secondary">Kembali ke pesan</a>
    </div>
    <article class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between gap-2">
                <div>
                    <h2 class="h5 fw-bold mb-1">{{ $contactMessage->subject }}</h2>
                    <p class="text-muted">{{ $contactMessage->name }} · {{ $contactMessage->email }} · {{ $contactMessage->phone }}</p>
                </div>
                <small class="text-muted">{{ $contactMessage->created_at->format('d M Y H:i') }}</small>
            </div>
            @if ($contactMessage->room)
                <p><strong>Terkait listing:</strong> {{ $contactMessage->room->name }}</p>
            @endif
            <div class="bg-light rounded p-3 mb-4">{{ $contactMessage->message }}</div>
            <div class="d-flex gap-2">
                <a class="btn btn-primary" href="mailto:{{ $contactMessage->email }}?subject={{ rawurlencode('Re: '.$contactMessage->subject) }}">Balas melalui email</a>
                <form action="{{ route('owner.messages.destroy', $contactMessage) }}" method="POST" onsubmit="return confirm('Hapus pesan ini?')">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-outline-danger" type="submit">Hapus pesan</button>
                </form>
            </div>
        </div>
    </article>
@endsection
