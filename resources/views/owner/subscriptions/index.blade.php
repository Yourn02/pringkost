@extends('layouts.owner')

@section('title', 'Pembayaran Tahunan Per Unit Kost')

@section('content')
<div class="container-fluid px-0">
    <div class="mb-4">
        <h2 class="h4 fw-bold text-dark mb-1">Pembayaran Tahunan Per Unit Kost</h2>
        <p class="text-muted small mb-0">
            Biaya langganan tahunan: <strong>Rp {{ number_format($annualFee, 0, ',', '.') }} / tahun</strong> per unit
            kost sebelum dipublikasikan.
        </p>
    </div>

    @if(session('success'))
    <div class="alert alert-success rounded-3">{{ session('success') }}</div>
    @endif

    @if($errors->any())
    <div class="alert alert-danger rounded-3">
        <ul class="mb-0 small">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- Form Upload Bukti Pembayaran -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3">Upload Bukti Pembayaran Kost</h5>
            <form action="{{ route('owner.subscriptions.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="row g-3 align-items-end">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Pilih Unit Kost</label>
                        <select name="kost_id" class="form-select" required>
                            <option value="">-- Pilih Kost --</option>
                            @foreach($kosts as $kost)
                            @php $chosenKostId = old('kost_id', $selectedKostId ?? null); @endphp
                            <option value="{{ $kost->id }}"
                                {{ (string)$chosenKostId === (string)$kost->id ? 'selected' : '' }}>
                                {{ $kost->name }}
                                ({{ $kost->hasActiveSubscription() ? 'Aktif s/d ' . $kost->active_until->format('d M Y') : 'Belum Aktif' }})
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Bukti Transfer (JPG/PNG/WEBP)</label>
                        <input type="file" name="proof_image" class="form-control" accept="image/*" required>
                    </div>
                </div>

                <div class="mt-3">
                    <button type="submit" class="btn btn-primary rounded-pill px-4">
                        Kirim Bukti Pembayaran
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Riwayat Pembayaran Tahunan -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3">Riwayat Pembayaran Tahunan</h5>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Nama Kost</th>
                            <th>Bukti</th>
                            <th>Status</th>
                            <th>Masa Aktif</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($subscriptions as $sub)
                        <tr>
                            <td class="fw-semibold">{{ $sub->kost->name ?? '-' }}</td>
                            <td>
                                <a href="{{ asset('storage/' . $sub->proof_image) }}" target="_blank"
                                    class="btn btn-sm btn-outline-secondary">
                                    Lihat Bukti
                                </a>
                            </td>
                            <td>
                                @if($sub->status === 'approved')
                                <span class="badge bg-success">Disetujui</span>
                                @elseif($sub->status === 'rejected')
                                <span class="badge bg-danger">Ditolak</span>
                                @else
                                <span class="badge bg-warning text-dark">Menunggu Verifikasi</span>
                                @endif
                            </td>
                            <td class="small">
                                @if($sub->starts_at && $sub->expires_at)
                                {{ $sub->starts_at->format('d M Y') }} s/d {{ $sub->expires_at->format('d M Y') }}
                                @else
                                -
                                @endif
                            </td>
                            <td class="small">
                                @if($sub->rejection_reason)
                                <span
                                    class="{{ $sub->status === 'rejected' ? 'text-danger fw-semibold' : 'text-muted' }}">
                                    {{ $sub->rejection_reason }}
                                </span>
                                @else
                                <span class="text-muted">Menunggu verifikasi admin</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Belum ada riwayat pembayaran tahunan.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection