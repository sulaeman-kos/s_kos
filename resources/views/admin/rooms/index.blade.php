@extends('layouts.admin')

@section('content')
@php($roomRoutePrefix = auth()->user()->role === 'owner' ? 'owner.rooms.' : 'admin.rooms.')
<style>
    body {
        background-color: #f8f9fa;
    }
    .card {
        transition: all 0.2s ease-in-out;
    }
    .card:hover {
        transform: translateY(-15px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }
</style>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-bold">Listing Kos Saya</h3>
        <a href="{{ route($roomRoutePrefix . 'create') }}" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Tambah Listing
        </a>
    </div>

    {{-- Alert sukses --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row">
        @forelse ($rooms as $room)
            <div class="col-md-4 mb-4">
                <div class="card h-100 shadow-sm">
                    @if ($room->cover_image)
                        <img src="{{ asset('storage/' . $room->cover_image) }}" class="card-img-top" alt="{{ $room->name }}" style="height:200px; object-fit:cover;">
                    @endif

                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title">{{ $room->name }}</h5>
                        <p class="text-muted mb-2">{{ $room->city }}</p>
                        @if ($room->is_verified)
                            <span class="badge bg-success mb-2 align-self-start"><i class="bi bi-patch-check-fill"></i> Terverifikasi</span>
                        @else
                            <span class="badge bg-secondary mb-2 align-self-start">Belum diverifikasi</span>
                        @endif
                        <p class="card-text flex-grow-1">{{ Str::limit($room->description, 100) }}</p>

                        <div class="mt-auto d-flex">
                            <div class="d-flex flex-column gap-2 w-100">
                                @if (auth()->user()->role === 'admin')
                                    <form action="{{ route('admin.rooms.verify', $room->id) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button class="btn btn-sm w-100 {{ $room->is_verified ? 'btn-outline-secondary' : 'btn-success' }}">
                                            {{ $room->is_verified ? 'Cabut verifikasi' : 'Verifikasi listing' }}
                                        </button>
                                    </form>
                                @endif
                                <a href="{{ route($roomRoutePrefix . 'edit', $room->id) }}" class="btn btn-warning btn-sm">Edit</a>
                                <form id="delete-form-{{ $room->id }}" action="{{ route($roomRoutePrefix . 'destroy', $room->id) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" class="btn btn-danger btn-sm w-100" onclick="confirmDelete({{ $room->id }})">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="text-center text-muted py-5">
                <i class="bi bi-box-seam" style="font-size: 2rem;"></i>
                <p class="mt-2">Belum ada data kamar</p>
            </div>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
<script>
function confirmDelete(id) {
    Swal.fire({
        title: 'Hapus kamar?',
        text: "Data tidak dapat dikembalikan setelah dihapus!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, hapus!',
        cancelButtonText: 'Batal',
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6'
    }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById(`delete-form-${id}`).submit();
        }
    })
}
</script>
@endpush
