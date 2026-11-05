@extends('layouts.admin')

@section('content')
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1">Profil bisnis kos</h1>
                <p class="text-muted mb-0">Informasi ini tampil pada halaman publik pemilik kos Anda.</p>
            </div>
            <a href="{{ route('owners.show', $ownerProfile->slug) }}" class="btn btn-outline-secondary" target="_blank">Lihat halaman publik</a>
        </div>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <form action="{{ route('owner.profile.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label" for="business_name">Nama usaha/pemilik</label>
                        <input id="business_name" name="business_name" class="form-control" value="{{ old('business_name', $ownerProfile->business_name) }}" required>
                        @error('business_name')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="slug">Alamat halaman publik</label>
                        <div class="input-group">
                            <span class="input-group-text">{{ url('/pemilik') }}/</span>
                            <input id="slug" name="slug" class="form-control" value="{{ old('slug', $ownerProfile->slug) }}" required>
                        </div>
                        @error('slug')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="tagline">Slogan</label>
                        <input id="tagline" name="tagline" class="form-control" value="{{ old('tagline', $ownerProfile->tagline) }}">
                        @error('tagline')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="description">Tentang usaha kos</label>
                        <textarea id="description" name="description" class="form-control" rows="4">{{ old('description', $ownerProfile->description) }}</textarea>
                        @error('description')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="story">Cerita pemilik</label>
                        <textarea id="story" name="story" class="form-control" rows="4">{{ old('story', $ownerProfile->story) }}</textarea>
                        @error('story')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="contact_email">Email kontak</label>
                            <input id="contact_email" type="email" name="contact_email" class="form-control" value="{{ old('contact_email', $ownerProfile->contact_email) }}">
                            @error('contact_email')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="phone">Nomor telepon</label>
                            <input id="phone" name="phone" class="form-control" value="{{ old('phone', $ownerProfile->phone) }}">
                            @error('phone')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="row">
                        @foreach (['logo_path' => 'Logo bisnis', 'photo_path' => 'Foto sampul'] as $field => $label)
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                                <input id="{{ $field }}" type="file" name="{{ $field }}" class="form-control" accept="image/*">
                                @if ($ownerProfile->$field)
                                    <img src="{{ Storage::url($ownerProfile->$field) }}" alt="{{ $label }} saat ini" class="img-thumbnail mt-2" style="max-height: 120px">
                                @endif
                                @error($field)<div class="text-danger small">{{ $message }}</div>@enderror
                            </div>
                        @endforeach
                    </div>
                    <button class="btn btn-primary" type="submit">Simpan profil</button>
                </form>
            </div>
        </div>
    </div>
@endsection
