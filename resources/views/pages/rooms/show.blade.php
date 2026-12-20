@extends('layouts.app')
@section('content')
    <div class="container py-5">
        <div class="row g-5">
            <!-- Image Gallery Section -->
            <div class="col-lg-7">
                <div class="position-relative mb-4">
                    {{-- <div id="roomCarousel" class="carousel slide" data-bs-ride="carousel">
                        <div class="carousel-inner rounded-4 shadow">
                            @foreach ($room->images as $index => $image)
                                <div class="carousel-item {{ $index == 0 ? 'active' : '' }}">
                                    <img src="{{ $image->path ? asset('storage/' . $image->path) : asset('images/room-placeholder.jpg') }}"
                                        class="d-block w-100" alt="{{ $room->name }} - Image {{ $index + 1 }}"
                                        style="height: 450px; object-fit: cover;">
                                </div>
                            @endforeach
                        </div>
                        <button class="carousel-control-prev" type="button" data-bs-target="#roomCarousel"
                            data-bs-slide="prev">
                            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">Previous</span>
                        </button>
                        <button class="carousel-control-next" type="button" data-bs-target="#roomCarousel"
                            data-bs-slide="next">
                            <span class="carousel-control-next-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">Next</span>
                        </button>
                        <div class="carousel-indicators position-absolute bottom-0 mb-3">
                            @foreach ($room->images as $index => $image)
                                <button type="button" data-bs-target="#roomCarousel" data-bs-slide-to="{{ $index }}"
                                    class="{{ $index == 0 ? 'active' : '' }}" aria-current="true"></button>
                            @endforeach
                        </div>
                    </div> --}}
                    <img src="{{ $room->cover_image ? asset('storage/' . $room->cover_image) : asset('images/room-placeholder.jpg') }}"
                        class="d-block w-100" alt="{{ $room->name }}" style="height: 450px; object-fit: cover;">

                    <!-- Status Badge Overlay -->
                    <span
                        class="position-absolute top-0 start-0 m-3 badge rounded-pill fs-6 p-2 fw-bold
                    @if ($room->status === 'available') bg-success
                    @elseif($room->status === 'occupied') bg-danger
                    @else bg-warning text-dark @endif">
                        {{ ucfirst($room->status) }}
                    </span>
                </div>

                <!-- Facilities Grid -->
                <div class="row row-cols-2 row-cols-md-3 g-3 mt-4">
                    @foreach ($room->facilities as $facility)
                        <div class="col">
                            <div class="card border-0 shadow-sm h-100 related-room-card overflow-hidden">
                                <div class="position-relative">
                                    <img src="{{ $facility->image_path ? asset('storage/' . $facility->image_path) : asset('images/facility-placeholder.jpg') }}"
                                        class="card-img-top" alt="{{ $facility->name }}"
                                        style="height: 200px; object-fit: cover;">
                                </div>
                                <div class="card-body p-3">
                                    <h5 class="card-title fw-bold">{{ $facility->name }}</h5>
                                    <p class="card-text text-muted mb-3">{{ Str::limit($facility->description, 50) }}</p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Details & Booking Section -->
            <div class="col-lg-5">
                <!-- Room Details Card -->
                <div class="card border-0 shadow-sm mb-4 rounded-4 overflow-hidden">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-start mb-4">
                            <div>
                                <h1 class="h2 fw-bold mb-1">{{ $room->name }}
                                    @if ($room->is_verified)
                                        <span class="badge bg-success fs-6 align-middle" title="Informasi dan kondisi kos telah diverifikasi admin S'Kos"><i class="bi bi-patch-check-fill"></i> Terverifikasi</span>
                                    @endif
                                </h1>
                                <p class="text-muted mb-0">
                                    <i class="fa-solid fa-map me-1"></i>
                                    {{ $room->city }}
                                </p>
                            </div>
                            <span class="display-6 fw-bold text-primary">
                                Rp {{ number_format($room->price, 0, ',', '.') }}<small
                                    class="fs-6 text-muted">/month</small>
                            </span>
                        </div>

                        <div class="d-flex mb-4">
                            <div class="me-4">
                                <i class="bi bi-rulers fs-4 text-primary"></i>
                                <span class="fw-bold ms-2">{{ $room->size }} m²</span>
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="d-flex align-items-center gap-2">
                            <span class="text-warning fs-5">★</span>
                            <strong>Kamar {{ number_format($room->reviews_avg_rating ?? 0, 1) }}</strong>
                            <span class="text-muted">| Kos {{ number_format($room->reviews_avg_environment_rating ?? 0, 1) }} ({{ $room->reviews->count() }} review)</span>
                        </div>

                        <hr class="my-4">

                        <h5 class="mb-3 fw-bold">Description</h5>
                        <p class="fs-5 text-muted">{{ $room->description }}</p>

                        <hr class="my-4">
                        @if ($room->owner)
                            <p class="mb-1"><strong>Pemilik:</strong>
                                @if ($room->owner->ownerProfile)
                                    <a href="{{ route('owners.show', $room->owner->ownerProfile->slug) }}">{{ $room->owner->ownerProfile->business_name }}</a>
                                @else
                                    {{ $room->owner->name }}
                                @endif
                            </p>
                            @if ($room->owner->ownerProfile)
                                <a href="{{ route('owners.show', $room->owner->ownerProfile->slug) }}" class="btn btn-outline-secondary btn-sm">Lihat profil pemilik</a>
                            @endif
                        @endif

                        <div class="d-grid gap-3">
                            @if ($room->status === 'available')
                                @auth
                                    @if ($room->owner_id === auth()->id())
                                        <button class="btn btn-outline-secondary btn-lg py-3" disabled>Ini listing kos Anda</button>
                                    @else
                                        <button class="btn btn-primary btn-lg py-3 fs-5 rounded-3 fw-bold" data-bs-toggle="modal"
                                            data-bs-target="#bookingModal">
                                            <i class="bi bi-calendar-check me-2"></i> Booking kos ini
                                        </button>
                                    @endif
                                @else
                                    <a class="btn btn-primary btn-lg py-3 fs-5 rounded-3 fw-bold" href="{{ route('login') }}">
                                        <i class="bi bi-box-arrow-in-right me-2"></i> Masuk untuk booking
                                    </a>
                                    <p class="small text-muted text-center mb-0">Belum punya akun? <a href="{{ route('register') }}">Daftar gratis</a>.</p>
                                @endauth
                            @else
                                <button class="btn btn-outline-secondary btn-lg py-3 fs-5 rounded-3 fw-bold" disabled>
                                    <i class="bi bi-x-circle me-2"></i> Currently Unavailable
                                </button>
                            @endif

                            {{-- <button class="btn btn-outline-primary py-3 fs-5 rounded-3 fw-bold">
                                <i class="bi bi-chat-left-text me-2"></i> Contact Owner
                            </button> --}}
                        </div>
                    </div>
                </div>

                @if ($room->owner_id && $room->owner?->role === 'owner')
                    <div class="card border-0 shadow-sm mb-4 rounded-4">
                        <div class="card-body p-4">
                            <h2 class="h5 fw-bold">Tanya pemilik kos</h2>
                            @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
                            <form action="{{ route('messages.room.store', $room) }}" method="POST">
                                @csrf
                                <div class="row g-2">
                                    <div class="col-md-6"><label class="form-label">Nama</label><input name="name" class="form-control" value="{{ old('name', auth()->user()?->name) }}" required></div>
                                    <div class="col-md-6"><label class="form-label">Email</label><input name="email" type="email" class="form-control" value="{{ old('email', auth()->user()?->email) }}" required></div>
                                    <div class="col-md-6"><label class="form-label">Telepon</label><input name="phone" class="form-control" value="{{ old('phone') }}" required></div>
                                    <div class="col-md-6"><label class="form-label">Subjek</label><input name="subject" class="form-control" value="{{ old('subject', 'Pertanyaan tentang '.$room->name) }}" required></div>
                                    <div class="col-12"><label class="form-label">Pesan</label><textarea name="message" rows="3" class="form-control" required>{{ old('message') }}</textarea></div>
                                </div>
                                @if ($errors->any())
                                    <div class="text-danger small mt-2">{{ $errors->first() }}</div>
                                @endif
                                <button class="btn btn-outline-primary mt-3" type="submit">Kirim pesan ke owner</button>
                            </form>
                        </div>
                    </div>
                @endif

                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <div class="card-header bg-white border-0 py-3">
                        <h5 class="fw-bold mb-0"><i class="bi bi-geo-alt text-primary me-2"></i> Location</h5>
                    </div>
                    <div class="card-body">
                        <p class="fw-bold mb-1">{{ $room->address }}</p>
                        <p class="text-muted mb-0">{{ $room->city }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Related Rooms Section -->
        <div class="mt-5 pt-4 border-top">
            <h2 class="h3 fw-bold mb-4">Similar Rooms</h2>
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                @foreach ($relatedRooms as $relatedRoom)
                    <div class="col">
                        <a href="{{ route('rooms.show', $relatedRoom->slug) }}" class="text-decoration-none">
                            <div class="card border-0 shadow-sm h-100 related-room-card overflow-hidden">
                                <div class="position-relative">
                                    <img src="{{ $relatedRoom->cover_image ? asset('storage/' . $relatedRoom->cover_image) : asset('images/room-placeholder.jpg') }}"
                                        class="card-img-top" alt="{{ $relatedRoom->name }}"
                                        style="height: 200px; object-fit: cover;">

                                    <span
                                        class="position-absolute top-0 end-0 m-2 badge rounded-pill
                                    @if ($relatedRoom->status === 'available') bg-success
                                    @elseif($relatedRoom->status === 'occupied') bg-danger
                                    @else bg-warning text-dark @endif">
                                        {{ ucfirst($relatedRoom->status) }}
                                    </span>
                                </div>
                                <div class="card-body p-3">
                                    <h5 class="card-title fw-bold">{{ $relatedRoom->name }}</h5>
                                    <p class="card-text text-muted mb-3">{{ $relatedRoom->city }}</p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="fw-bold text-primary">Rp
                                            {{ number_format($relatedRoom->price, 0, ',', '.') }}</span>
                                        <span class="badge bg-light text-dark">{{ $relatedRoom->size }} m²</span>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <section class="container py-4">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                <h2 class="h4 fw-bold mb-1">Review penghuni</h2>
                <p class="text-muted">Review tersedia setelah pembayaran booking berhasil. Nilai kamar dan lingkungan kos secara terpisah.</p>

                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @error('review')
                    <div class="alert alert-warning">{{ $message }}</div>
                @enderror

                @forelse ($room->reviews as $review)
                    <article class="border-top py-3">
                        <div class="d-flex justify-content-between">
                            <strong>{{ $review->user->name }}</strong>
                            <span class="text-warning">Kamar {{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
                        </div>
                        <div class="small text-warning mb-2">Lingkungan kos {{ str_repeat('★', $review->environment_rating ?? 0) }}{{ str_repeat('☆', 5 - ($review->environment_rating ?? 0)) }}</div>
                        <p class="mb-1">{{ $review->comment }}</p>
                        <small class="text-muted">{{ $review->created_at->format('d M Y') }}</small>
                    </article>
                @empty
                    <p class="text-muted">Belum ada review untuk kos ini.</p>
                @endforelse

                @auth
                    @if ($hasPaidBooking && !$existingReview)
                        <form action="{{ route('rooms.reviews.store', $room) }}" method="POST" class="border-top pt-3">
                            @csrf
                            <div class="mb-3">
                                <label for="rating" class="form-label">Penilaian kondisi kamar</label>
                                <select id="rating" name="rating" class="form-select" required>
                                    <option value="">Pilih bintang</option>
                                    @for ($rating = 5; $rating >= 1; $rating--)
                                        <option value="{{ $rating }}" {{ old('rating') == $rating ? 'selected' : '' }}>{{ $rating }} bintang</option>
                                    @endfor
                                </select>
                                @error('rating')<div class="text-danger small">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label for="environment_rating" class="form-label">Penilaian lingkungan kos</label>
                                <select id="environment_rating" name="environment_rating" class="form-select" required>
                                    <option value="">Pilih bintang</option>
                                    @for ($rating = 5; $rating >= 1; $rating--)
                                        <option value="{{ $rating }}" {{ old('environment_rating') == $rating ? 'selected' : '' }}>{{ $rating }} bintang</option>
                                    @endfor
                                </select>
                                @error('environment_rating')<div class="text-danger small">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label for="comment" class="form-label">Pengalaman Anda</label>
                                <textarea id="comment" name="comment" class="form-control" rows="3" maxlength="2000" required>{{ old('comment') }}</textarea>
                                @error('comment')<div class="text-danger small">{{ $message }}</div>@enderror
                            </div>
                            <button class="btn btn-primary" type="submit">Kirim review</button>
                        </form>
                    @elseif ($existingReview)
                        <p class="text-muted border-top pt-3 mb-0">Anda sudah memberikan review untuk kos ini.</p>
                    @else
                        <p class="text-muted border-top pt-3 mb-0">Selesaikan pembayaran booking untuk memberi review.</p>
                    @endif
                @else
                    <p class="border-top pt-3 mb-0"><a href="{{ route('login') }}">Masuk</a> atau <a href="{{ route('register') }}">daftar</a> untuk memberi review setelah booking.</p>
                @endauth
            </div>
        </div>
    </section>

    @auth
    @if ($room->status === 'available' && $room->owner_id !== auth()->id())
    <div class="modal fade" id="bookingModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 rounded-4 shadow">
                <div class="modal-header bg-primary text-white border-0 py-3 ps-4">
                    <h5 class="modal-title fw-bold fs-4">
                        <i class="bi bi-calendar-check me-2"></i> Book Room: {{ $room->name }}
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <form action="{{ route('bookings.customer.store') }}" method="POST">
                        @csrf
                        <p class="text-muted">Booking sebagai {{ auth()->user()->name }} ({{ auth()->user()->email }}).</p>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nomor telepon</label>
                            <input type="tel" name="phone" class="form-control form-control-lg rounded-3"
                                value="{{ old('phone') }}" placeholder="0812-3456-7890" required>
                            @error('phone')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-bold">Durasi sewa</label>
                            <select name="duration" class="form-select form-select-lg rounded-3" required>
                                <option value="3 months">3 bulan</option>
                                <option value="6 months">6 bulan</option>
                                <option value="1 year">1 tahun</option>
                            </select>
                            @error('duration')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" id="termsCheck" required>
                            <label class="form-check-label" for="termsCheck">
                                Saya menyetujui <a href="{{ route('terms.show') }}"
                                    class="text-primary text-decoration-underline" target="_blank">syarat dan ketentuan</a>
                            </label>
                        </div>
                        <input type="hidden" name="room_id" value="{{ $room->id }}">
                        @error('room_id')<div class="text-danger small mb-3">{{ $message }}</div>@enderror
                        <button type="submit" class="btn btn-primary btn-lg w-100 py-3 fw-bold">
                            <i class="bi bi-check-circle me-2"></i> Kirim permintaan booking
                        </button>
                    </form>
                </div>
                @if ($errors->has('phone') || $errors->has('duration') || $errors->has('room_id'))
                    <script>
                        document.addEventListener('DOMContentLoaded', () => {
                            new bootstrap.Modal(document.getElementById('bookingModal')).show();
                        });
                    </script>
                @endif
                @endif
                @endauth
            </div>
        </div>
    </div>

    @push('styles')
        <style>
            .carousel-item img {
                transition: transform 0.5s ease;
            }

            .carousel-item.active img {
                transform: scale(1.05);
            }

            .related-room-card {
                transition: all 0.3s ease;
                border-radius: 16px !important;
            }

            .related-room-card:hover {
                transform: translateY(-5px);
                box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1) !important;
            }

            .card-img-top {
                object-fit: cover;
                height: 200px;
                transition: transform 0.3s ease;
            }

            .related-room-card:hover .card-img-top {
                transform: scale(1.03);
            }

            .modal-content {
                border: none;
                box-shadow: 0 15px 50px rgba(0, 0, 0, 0.2);
            }

            .modal-header {
                border-radius: 16px 16px 0 0 !important;
            }

            @media (max-width: 768px) {
                .carousel-inner {
                    height: 300px !important;
                }
            }
        </style>
    @endpush

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                // Initialize carousel with pause on hover
                const carousel = new bootstrap.Carousel(document.getElementById('roomCarousel'), {
                    interval: 5000,
                    pause: 'hover'
                });

                // Smooth scroll for anchor links
                document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                    anchor.addEventListener('click', function(e) {
                        e.preventDefault();
                        document.querySelector(this.getAttribute('href')).scrollIntoView({
                            behavior: 'smooth'
                        });
                    });
                });
            });
        </script>
    @endpush
@endsection
