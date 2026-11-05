@extends('layouts.admin')

@section('content')
    @php($roomRoutePrefix = auth()->user()->role === 'owner' ? 'owner.rooms.' : 'admin.rooms.')
    <div class="container mt-4">
        <h3>Daftarkan Kos</h3>

        <form action="{{ route($roomRoutePrefix . 'store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            <div class="mb-3">
                <label for="name" class="form-label">Nama kos / kamar</label>
                <input type="text" name="name" id="name" class="form-control" value="{{ old('name') }}" required>
            </div>
            <div class="mb-3">
                <label for="city" class="form-label">Kota / Kabupaten</label>
                <input type="text" name="city" id="city" class="form-control" value="{{ old('city') }}" required>
            </div>
            <div class="mb-3">
                <label for="address" class="form-label">Alamat lengkap</label>
                <textarea name="address" id="address" class="form-control" rows="2" required>{{ old('address') }}</textarea>
            </div>
            <div class="mb-3">
                <label for="price" class="form-label">Harga (Rp)</label>
                <input type="number" name="price" id="price" class="form-control" value="{{ old('price') }}" min="0" required>
            </div>

            <div class="mb-3">
                <label for="size" class="form-label">Ukuran (contoh: 3x4)</label>
                <input type="text" name="size" id="size" class="form-control" value="{{ old('size') }}" required>
            </div>

            <div class="mb-3">
                <label for="status" class="form-label">Status</label>
                <select name="status" id="status" class="form-select" required>
                    <option value="available">Tersedia</option>
                    <option value="occupied">Terisi</option>
                    <option value="maintenance">Perbaikan</option>
                </select>
            </div>

            <div class="mb-3">
                <label for="description" class="form-label">Deskripsi</label>
                <textarea name="description" id="description" class="form-control" rows="3" required>{{ old('description') }}</textarea>
            </div>

            <div class="mb-3">
                <label>Foto utama kos</label><br>
                <input type="file" name="cover_image" class="form-control" accept="image/*" required>
            </div>

            <div class="d-grid gap-2">
                <button class="btn btn-success">Simpan</button>
                <a href="{{ route($roomRoutePrefix . 'index') }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
@endsection
