@extends('layouts.admin')

@section('content')
    @php($facilityRoutePrefix = auth()->user()->role === 'owner' ? 'owner.facilities.' : 'admin.facilities.')
    <div class="container mt-4">
        <h3>Edit Fasilitas</h3>

        <form action="{{ route($facilityRoutePrefix . 'update', $facility->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            @if ($errors->any())
                <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif

            <div class="mb-3">
                <label for="room">Kamar</label>
                <select name="room_id" id="room" class="form-select" required>
                    @foreach ($rooms as $room)
                        <option value="{{ $room->id }}" {{ $facility->room_id == $room->id ? 'selected' : '' }}>
                            {{ $room->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="mb-3">
                <label>Nama Fasilitas</label>
                <input type="text" name="name" value="{{ old('name', $facility->name) }}" class="form-control" required>
            </div>

            <div class="mb-3">
                <label>Deskripsi</label>
                <input type="text" name="description" value="{{ old('description', $facility->description) }}" class="form-control" required>
            </div>

            <div class="mb-3">
                <label>Kategori</label>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="categories" value="Kasur" id="kasur" required {{ old('categories', $facility->categories) === 'Kasur' ? 'checked' : '' }}>
                            <label class="form-check-label" for="kasur">Kasur</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="categories" value="Lemari" id="lemari" {{ old('categories', $facility->categories) === 'Lemari' ? 'checked' : '' }}>
                            <label class="form-check-label" for="lemari">Lemari</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="categories" value="Meja" id="meja" {{ old('categories', $facility->categories) === 'Meja' ? 'checked' : '' }}>
                            <label class="form-check-label" for="meja">Meja</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="categories" value="Kursi" id="kursi" {{ old('categories', $facility->categories) === 'Kursi' ? 'checked' : '' }}>
                            <label class="form-check-label" for="kursi">Kursi</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="categories" value="AC" id="ac" {{ old('categories', $facility->categories) === 'AC' ? 'checked' : '' }}>
                            <label class="form-check-label" for="ac">AC</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="categories" value="Kipas Angin"
                                id="kipas" {{ old('categories', $facility->categories) === 'Kipas Angin' ? 'checked' : '' }}>
                            <label class="form-check-label" for="kipas">Kipas Angin</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="categories" value="TV" id="tv" {{ old('categories', $facility->categories) === 'TV' ? 'checked' : '' }}>
                            <label class="form-check-label" for="tv">TV</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="categories" value="Jendela" id="jendela" {{ old('categories', $facility->categories) === 'Jendela' ? 'checked' : '' }}>
                            <label class="form-check-label" for="jendela">Jendela</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="categories" value="Gorden" id="gorden" {{ old('categories', $facility->categories) === 'Gorden' ? 'checked' : '' }}>
                            <label class="form-check-label" for="gorden">Gorden</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="categories" value="Colokan listrik"
                                id="colokan" {{ old('categories', $facility->categories) === 'Colokan listrik' ? 'checked' : '' }}>
                            <label class="form-check-label" for="colokan">Colokan listrik</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="categories" value="Lampu"
                                id="lampu" {{ old('categories', $facility->categories) === 'Lampu' ? 'checked' : '' }}>
                            <label class="form-check-label" for="lampu">Lampu</label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <label>Gambar</label><br>
                @if ($facility->image_path)
                    <img src="{{ asset('storage/' . $facility->image_path) }}" width="120" class="rounded mb-2"><br>
                @endif
                <input type="file" name="image" class="form-control" accept="image/*">
            </div>

            <div class="d-grid gap-2">
                <button class="btn btn-success">Simpan</button>
                <a href="{{ route($facilityRoutePrefix . 'index') }}" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
@endsection
