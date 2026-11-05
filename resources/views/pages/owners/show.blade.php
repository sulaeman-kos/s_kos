@extends('layouts.app')

@section('content')
    <section class="container py-5">
        <div class="card border-0 shadow-sm overflow-hidden mb-4">
            @if ($ownerProfile->photo_path)
                <img src="{{ Storage::url($ownerProfile->photo_path) }}" class="w-100" alt="{{ $ownerProfile->business_name }}" style="height: 320px; object-fit: cover">
            @endif
            <div class="card-body p-4 p-lg-5">
                <div class="d-flex gap-3 align-items-center mb-3">
                    @if ($ownerProfile->logo_path)
                        <img src="{{ Storage::url($ownerProfile->logo_path) }}" alt="Logo {{ $ownerProfile->business_name }}" class="rounded-circle" style="width: 72px; height: 72px; object-fit: cover">
                    @endif
                    <div>
                        <h1 class="h2 fw-bold mb-1">{{ $ownerProfile->business_name }}</h1>
                        @if ($ownerProfile->tagline)<p class="text-muted mb-0">{{ $ownerProfile->tagline }}</p>@endif
                    </div>
                </div>
                @if ($ownerProfile->description)<p class="lead">{{ $ownerProfile->description }}</p>@endif
                @if ($ownerProfile->story)<p class="mb-2">{{ $ownerProfile->story }}</p>@endif
                @if ($ownerProfile->phone || $ownerProfile->contact_email)
                    <p class="small text-muted mb-0">
                        @if ($ownerProfile->phone)Telepon: {{ $ownerProfile->phone }}@endif
                        @if ($ownerProfile->phone && $ownerProfile->contact_email) · @endif
                        @if ($ownerProfile->contact_email)Email: {{ $ownerProfile->contact_email }}@endif
                    </p>
                @endif
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h3 fw-bold mb-0">Kos yang dikelola</h2>
            <span class="text-muted">{{ $ownerProfile->owner->rooms->count() }} listing</span>
        </div>
        <div class="row g-3 mb-5">
            @forelse ($ownerProfile->owner->rooms as $room)
                <div class="col-md-6 col-xl-4">
                    <article class="card border-0 shadow-sm h-100">
                        <img src="{{ $room->cover_image ? Storage::url($room->cover_image) : asset('images/room-placeholder.jpg') }}" class="card-img-top" alt="{{ $room->name }}" style="height: 210px; object-fit: cover">
                        <div class="card-body">
                            <h3 class="h5 fw-bold">{{ $room->name }}</h3>
                            <p class="text-muted">{{ $room->city }}</p>
                            <p class="mb-2">Rp {{ number_format($room->price, 0, ',', '.') }} / bulan</p>
                            <p class="small text-muted">Kamar {{ number_format($room->reviews_avg_rating ?? 0, 1) }}/5 · Lingkungan {{ number_format($room->reviews_avg_environment_rating ?? 0, 1) }}/5</p>
                            <span class="badge {{ $room->status === 'available' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($room->status) }}</span>
                            <a href="{{ route('rooms.show', $room->slug) }}" class="btn btn-outline-primary btn-sm float-end">Lihat kos</a>
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12"><div class="alert alert-info">Pemilik ini belum memiliki listing.</div></div>
            @endforelse
        </div>

        <section class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h2 class="h4 fw-bold">Hubungi pemilik</h2>
                @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
                @if ($errors->any())
                    <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                @endif
                <form action="{{ route('messages.owner.store', $ownerProfile->slug) }}" method="POST">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Nama</label><input name="name" class="form-control" value="{{ old('name', auth()->user()?->name) }}" required></div>
                        <div class="col-md-6"><label class="form-label">Email</label><input name="email" type="email" class="form-control" value="{{ old('email', auth()->user()?->email) }}" required></div>
                        <div class="col-md-6"><label class="form-label">Telepon</label><input name="phone" class="form-control" value="{{ old('phone') }}" required></div>
                        <div class="col-md-6"><label class="form-label">Subjek</label><input name="subject" class="form-control" value="{{ old('subject') }}" required></div>
                        <div class="col-12"><label class="form-label">Pesan</label><textarea name="message" rows="4" class="form-control" required>{{ old('message') }}</textarea></div>
                    </div>
                    <button class="btn btn-primary mt-3" type="submit">Kirim pesan ke pemilik</button>
                </form>
            </div>
        </section>
    </section>
@endsection
