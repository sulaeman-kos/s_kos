@extends('layouts.admin')

@section('content')
    @php($facilityRoutePrefix = auth()->user()->role === 'owner' ? 'owner.facilities.' : 'admin.facilities.')
    <div class="container mt-4">
        <h3>Tambah Fasilitas</h3>

        <form action="{{ route($facilityRoutePrefix . 'store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            @if ($errors->any())
                <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif

            <div class="mb-3">
                <label for="room">Kamar</label>
                <select name="room_id" id="room" class="form-select" required>
                    @foreach ($rooms as $room)
                        <option value="{{ $room->id }}" {{ old('room_id') == $room->id ? 'selected' : '' }}>{{ $room->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="mb-3">
                <label>Nama Fasilitas</label>
                <input type="text" name="name" value="{{ old('name') }}" class="form-control" required>
            </div>

            <div class="mb-3">
                <label>Deskripsi</label>
                <input type="text" name="description" value="{{ old('description') }}" class="form-control" required>
            </div>

            <div class="mb-3">
                <label>Kategori</label>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="categories" value="Kasur" id="kasur" required {{ old('categories') === 'Kasur' ? 'checked' : '' }}>
                            <label class="form-check-label" for="kasur">Kasur</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="categories" value="Lemari" id="lemari" {{ old('categories') === 'Lemari' ? 'checked' : '' }}>
                            <label class="form-check-label" for="lemari">Lemari</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="categories" value="Meja" id="meja" {{ old('categories') === 'Meja' ? 'checked' : '' }}>
                            <label class="form-check-label" for="meja">Meja</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="categories" value="Kursi" id="kursi" {{ old('categories') === 'Kursi' ? 'checked' : '' }}>
                            <label class="form-check-label" for="kursi">Kursi</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="categories" value="AC" id="ac" {{ old('categories') === 'AC' ? 'checked' : '' }}>
                            <label class="form-check-label" for="ac">AC</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="categories" value="Kipas Angin"
                                id="kipas" {{ old('categories') === 'Kipas Angin' ? 'checked' : '' }}>
                            <label class="form-check-label" for="kipas">Kipas Angin</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="categories" value="TV" id="tv" {{ old('categories') === 'TV' ? 'checked' : '' }}>
                            <label class="form-check-label" for="tv">TV</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="categories" value="Jendela" id="jendela" {{ old('categories') === 'Jendela' ? 'checked' : '' }}>
                            <label class="form-check-label" for="jendela">Jendela</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="categories" value="Gorden" id="gorden" {{ old('categories') === 'Gorden' ? 'checked' : '' }}>
                            <label class="form-check-label" for="gorden">Gorden</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="categories" value="Colokan listrik"
                                id="colokan" {{ old('categories') === 'Colokan listrik' ? 'checked' : '' }}>
                            <label class="form-check-label" for="colokan">Colokan listrik</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="categories" value="Lampu"
                                id="lampu" {{ old('categories') === 'Lampu' ? 'checked' : '' }}>
                            <label class="form-check-label" for="lampu">Lampu</label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <label>Gambar</label>
                <input type="file" name="image" class="form-control" accept="image/*">
            </div>

            <div class="d-grid gap-2">
                <button class="btn btn-success">Simpan</button>
                <a href="{{ route($facilityRoutePrefix . 'index') }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
@endsection
