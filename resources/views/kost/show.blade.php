@extends('layouts.app')

@section('content')
<div class="container py-5">
    <!-- Breadcrumb / Back Link -->
    <div class="mb-4">
        <a href="{{ route('kost.index') }}" class="text-decoration-none text-muted small fw-semibold">
            <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Jelajah Kost
        </a>
    </div>

    <div class="row g-4">
        <!-- Kolom Kiri: Galeri Foto, Detail Info, Fasilitas, Peta -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm p-4 mb-4" style="background-color: #FFFFFF; border-radius: 24px; border: 1px solid var(--pk-cream-dark);">
                <!-- Header Title & Badges -->
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <span class="badge-editorial badge-type-{{ $kost->type }} text-capitalize mb-2 d-inline-block">
                            Kost {{ $kost->type }}
                        </span>
                        <h1 class="fw-extrabold text-dark mb-1" style="font-size: 2rem; letter-spacing: -0.5px;">
                            {{ $kost->name }}
                        </h1>
                        <p class="text-muted mb-0">
                            <i class="fa-solid fa-location-dot me-1 text-danger"></i> {{ $kost->address }}
                        </p>
                    </div>

                    @auth
                    <form action="{{ route('wishlist.toggle', $kost->id) }}" method="POST">
                        @csrf
                        @php
                            $isFavorited = \App\Models\Wishlist::where('user_id', auth()->id())->where('kost_id', $kost->id)->exists();
                        @endphp
                        <button type="submit" class="btn btn-sm px-3 py-2 rounded-pill fw-semibold border" 
                            style="{{ $isFavorited ? 'background-color: #FEE2E2; color: #DC2626; border-color: #FCA5A5;' : 'background-color: var(--pk-cream-light); color: var(--pk-black-muted); border-color: var(--pk-cream-dark);' }}">
                            <i class="{{ $isFavorited ? 'fa-solid' : 'fa-regular' }} fa-heart me-1"></i>
                            {{ $isFavorited ? 'Tersimpan' : 'Simpan' }}
                        </button>
                    </form>
                    @endauth
                </div>

                <!-- Galeri Foto / Cover Image -->
                <div class="rounded-4 overflow-hidden mb-4 position-relative" style="background-color: var(--pk-cream-light); max-height: 420px;">
                    @if($kost->images->isNotEmpty())
                        <div id="kostCarousel" class="carousel slide" data-bs-ride="carousel">
                            <div class="carousel-inner">
                                @foreach($kost->images as $index => $img)
                                <div class="carousel-item {{ $index === 0 ? 'active' : '' }}">
                                    <img src="{{ asset('storage/' . $img->image_path) }}" class="d-block w-100 object-fit-cover" style="height: 400px;" alt="Foto Kost {{ $kost->name }}">
                                </div>
                                @endforeach
                            </div>
                            @if($kost->images->count() > 1)
                            <button class="carousel-control-prev" type="button" data-bs-target="#kostCarousel" data-bs-slide="prev">
                                <span class="carousel-control-prev-icon"></span>
                            </button>
                            <button class="carousel-control-next" type="button" data-bs-target="#kostCarousel" data-bs-slide="next">
                                <span class="carousel-control-next-icon"></span>
                            </button>
                            @endif
                        </div>
                    @else
                        <div class="py-5 text-center text-muted">
                            <i class="fa-regular fa-image display-3 opacity-25 mb-2"></i>
                            <p class="small mb-0">Belum ada foto yang diunggah pemilik</p>
                        </div>
                    @endif
                </div>

                <!-- Fasilitas Kost -->
                <div class="mb-4">
                    <h5 class="fw-extrabold text-dark mb-3">Fasilitas yang Disediakan</h5>
                    @if($kost->facilities->isNotEmpty())
                    <div class="row g-2">
                        @foreach($kost->facilities as $fac)
                        <div class="col-sm-6 col-md-4">
                            <div class="p-2 rounded-3 d-flex align-items-center gap-2" style="background-color: var(--pk-cream-light); border: 1px solid var(--pk-cream-dark);">
                                <i class="fa-solid fa-circle-check text-success small"></i>
                                <span class="small fw-semibold text-dark">{{ $fac->name }}</span>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @else
                    <p class="text-muted small">Tidak ada keterangan fasilitas tambahan.</p>
                    @endif
                </div>

                <hr style="border-color: var(--pk-cream-dark);">

                <!-- Deskripsi Lengkap -->
                <div class="mb-4">
                    <h5 class="fw-extrabold text-dark mb-3">Deskripsi & Peraturan Kost</h5>
                    <p class="text-secondary" style="line-height: 1.8;">
                        {!! nl2br(e($kost->description ?? 'Pemilik belum menambahkan deskripsi untuk properti kost ini.')) !!}
                    </p>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Card Aksi, Kontak WhatsApp & Form Pengajuan -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm p-4 sticky-top" style="top: 100px; background-color: #FFFFFF; border-radius: 24px; border: 1px solid var(--pk-cream-dark);">
                <!-- Harga -->
                <div class="mb-4">
                    <span class="text-muted small text-uppercase fw-bold" style="letter-spacing: 0.5px;">Biaya Sewa</span>
                    <div class="d-flex align-items-baseline gap-1 mt-1">
                        <span class="display-6 fw-extrabold" style="color: var(--pk-burnt);">
                            Rp {{ number_format($kost->price, 0, ',', '.') }}
                        </span>
                        <span class="text-muted fw-semibold">/ bulan</span>
                    </div>
                </div>

                <!-- Info Ketersediaan Kamar -->
                <div class="p-3 rounded-4 mb-4" style="background-color: var(--pk-cream-light); border: 1px solid var(--pk-cream-dark);">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small text-muted">Total Kamar:</span>
                        <span class="fw-bold text-dark">{{ $kost->total_rooms }} Kamar</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="small text-muted">Kamar Tersedia:</span>
                        <span class="badge px-3 py-1 rounded-pill {{ $kost->available_rooms > 0 ? 'bg-success text-white' : 'bg-danger text-white' }} fw-bold">
                            {{ $kost->available_rooms > 0 ? $kost->available_rooms . ' Kamar Tersedia' : 'Penuh' }}
                        </span>
                    </div>
                </div>

                <!-- Tombol WhatsApp Direct Action (Design Guidelines Spesifikasi) -->
                @php
                    $ownerPhone = $kost->user->phone ?? '';
                    // Bersihkan nomor handphone ke format standar internasional WA (628...)
                    $cleanPhone = preg_replace('/[^0-9]/', '', $ownerPhone);
                    if (str_starts_with($cleanPhone, '0')) {
                        $cleanPhone = '62' . substr($cleanPhone, 1);
                    }
                    $waText = urlencode("Halo, saya melihat kost *{$kost->name}* di PringKost. Apakah kamar masih tersedia?");
                @endphp

                @if($cleanPhone)
                <a href="https://wa.me/{{ $cleanPhone }}?text={{ $waText }}" target="_blank" class="btn-whatsapp w-100 mb-3 text-decoration-none">
                    <i class="fa-brands fa-whatsapp fs-5"></i>
                    <span>Tanya Pemilik via WhatsApp</span>
                </a>
                @else
                <div class="alert alert-secondary py-2 small text-center mb-3">
                    Kontak WhatsApp pemilik belum tercantum.
                </div>
                @endif

                <!-- Ajukan Sewa Form -->
                <div class="pt-3 border-top" style="border-color: var(--pk-cream-dark) !important;">
                    <h6 class="fw-bold text-dark mb-3">Ajukan Booking / Reservasi</h6>
                    <form action="{{ route('booking.store', $kost->id) }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">Mulai Tanggal</label>
                            <input type="date" class="form-control form-control-editorial" name="start_date" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">Durasi Sewa (Bulan)</label>
                            <input type="number" class="form-control form-control-editorial" name="duration_months" value="1" min="1" required>
                        </div>
                        <button type="submit" class="btn btn-burnt w-100">
                            Ajukan Sewa Kamar
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
