@extends('layouts.admin')

@section('title', 'Verifikasi Pembayaran Tahunan Kost')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h2 class="h4 fw-bold text-dark mb-1">Verifikasi Pembayaran Tahunan Per Kost</h2>
            <p class="text-muted small mb-0">Setujui bukti pembayaran tahunan agar unit kost mendapatkan masa aktif 1
                tahun.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.subscriptions.index') }}" class="btn btn-sm btn-outline-secondary">Semua</a>
            <a href="{{ route('admin.subscriptions.index', ['status' => 'pending']) }}"
                class="btn btn-sm btn-outline-warning">Menunggu Verifikasi</a>
            <a href="{{ route('admin.subscriptions.index', ['status' => 'approved']) }}"
                class="btn btn-sm btn-outline-success">Disetujui</a>
            <a href="{{ route('admin.subscriptions.index', ['status' => 'rejected']) }}"
                class="btn btn-sm btn-outline-danger">Ditolak</a>
        </div>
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

    <div class="card border-0 shadow-sm rounded-4 bg-white">
        <div class="card-body p-4">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Owner</th>
                            <th>Unit Kost</th>
                            <th>Bukti</th>
                            <th>Status</th>
                            <th>Keterangan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($subscriptions as $sub)
                        @php
                        $statusBadge = match($sub->status) {
                        'approved' => ['label' => 'Disetujui', 'class' => 'bg-success'],
                        'rejected' => ['label' => 'Ditolak', 'class' => 'bg-danger'],
                        default => ['label' => 'Menunggu Verifikasi', 'class' => 'bg-warning text-dark'],
                        };
                        $defaultDecision = $sub->status === 'rejected' ? 'approved' : 'rejected';
                        @endphp
                        <tr>
                            <td>{{ $sub->user->name ?? '-' }}</td>
                            <td class="fw-semibold">{{ $sub->kost->name ?? '-' }}</td>
                            <td>
                                <a href="{{ asset('storage/' . $sub->proof_image) }}" target="_blank"
                                    class="btn btn-sm btn-outline-primary">
                                    Lihat Foto
                                </a>
                            </td>
                            <td>
                                <span class="badge {{ $statusBadge['class'] }}">
                                    {{ $statusBadge['label'] }}
                                </span>
                                @if($sub->expires_at)
                                <div class="small text-muted mt-1">Batas Aktif: {{ $sub->expires_at->format('d M Y') }}
                                </div>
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
                            <td>
                                @if($sub->status === 'pending')
                                <div id="action-buttons-{{ $sub->id }}" class="d-flex flex-wrap gap-1">
                                    <form action="{{ route('admin.subscriptions.approve', $sub->id) }}" method="POST"
                                        class="d-inline m-0">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-success">Setujui</button>
                                    </form>

                                    <button type="button" class="btn btn-sm btn-danger js-toggle-reject"
                                        data-id="{{ $sub->id }}">
                                        Tolak
                                    </button>
                                </div>

                                <form id="reject-form-{{ $sub->id }}"
                                    action="{{ route('admin.subscriptions.reject', $sub->id) }}" method="POST"
                                    class="d-none mt-1">
                                    @csrf
                                    @method('PATCH')
                                    <div class="d-flex flex-column gap-1" style="min-width: 210px;">
                                        <select name="rejection_reason" class="form-select form-select-sm" required>
                                            <option value="">-- Pilih Alasan Tolak --</option>
                                            @foreach($rejectionReasons ?? [] as $reason)
                                            <option value="{{ $reason }}">{{ $reason }}</option>
                                            @endforeach
                                        </select>
                                        <div class="d-flex gap-1">
                                            <button type="submit" class="btn btn-sm btn-danger flex-grow-1">Konfirmasi
                                                Tolak</button>
                                            <button type="button" class="btn btn-sm btn-light border js-toggle-reject"
                                                data-id="{{ $sub->id }}">
                                                Batal
                                            </button>
                                        </div>
                                    </div>
                                </form>
                                @elseif(in_array($sub->status, ['approved', 'rejected']))
                                <div id="edit-trigger-{{ $sub->id }}">
                                    <button type="button" class="btn btn-sm btn-outline-secondary js-toggle-edit"
                                        data-id="{{ $sub->id }}">
                                        <i class="fa-solid fa-pen-to-square me-1"></i> Edit
                                    </button>
                                </div>

                                <form id="edit-form-{{ $sub->id }}"
                                    action="{{ route('admin.subscriptions.decision', $sub->id) }}" method="POST"
                                    class="d-none mt-1">
                                    @csrf
                                    @method('PATCH')
                                    <div class="d-flex flex-column gap-1" style="min-width: 225px;">
                                        <select name="decision" class="form-select form-select-sm js-decision-select"
                                            data-id="{{ $sub->id }}" required>
                                            <option value="approved"
                                                {{ $defaultDecision === 'approved' ? 'selected' : '' }}>
                                                Ubah Jadi Disetujui
                                            </option>
                                            <option value="rejected"
                                                {{ $defaultDecision === 'rejected' ? 'selected' : '' }}>
                                                Ubah Jadi Ditolak
                                            </option>
                                        </select>

                                        <div id="edit-approve-note-{{ $sub->id }}"
                                            class="{{ $defaultDecision === 'approved' ? '' : 'd-none' }}">
                                            <input type="text" name="note" class="form-control form-control-sm"
                                                value="{{ $sub->status === 'approved' ? $sub->rejection_reason : '' }}"
                                                placeholder="Keterangan persetujuan...">
                                        </div>

                                        <div id="edit-reject-reason-{{ $sub->id }}"
                                            class="{{ $defaultDecision === 'rejected' ? '' : 'd-none' }}">
                                            <select name="rejection_reason" class="form-select form-select-sm"
                                                {{ $defaultDecision === 'rejected' ? 'required' : '' }}>
                                                <option value="">-- Pilih Alasan Tolak --</option>
                                                @foreach($rejectionReasons ?? [] as $reason)
                                                <option value="{{ $reason }}"
                                                    {{ $sub->rejection_reason === $reason ? 'selected' : '' }}>
                                                    {{ $reason }}
                                                </option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="d-flex gap-1">
                                            <button type="submit"
                                                class="btn btn-sm btn-primary flex-grow-1">Simpan</button>
                                            <button type="button" class="btn btn-sm btn-light border js-toggle-edit"
                                                data-id="{{ $sub->id }}">
                                                Batal
                                            </button>
                                        </div>
                                    </div>
                                </form>
                                @else
                                <span class="text-muted small">Selesai</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">Belum ada data pembayaran tahunan.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if(method_exists($subscriptions, 'links'))
            <div class="mt-3">
                {{ $subscriptions->links() }}
            </div>
            @endif
        </div>
    </div>

    <script>
    function toggleRejectBox(id) {
        const buttonsEl = document.getElementById('action-buttons-' + id);
        const formEl = document.getElementById('reject-form-' + id);
        if (!buttonsEl || !formEl) return;

        const isHidden = formEl.classList.contains('d-none');
        formEl.classList.toggle('d-none', !isHidden);
        buttonsEl.classList.toggle('d-none', isHidden);
    }

    function toggleEditBox(id) {
        const triggerEl = document.getElementById('edit-trigger-' + id);
        const formEl = document.getElementById('edit-form-' + id);
        if (!triggerEl || !formEl) return;

        const isHidden = formEl.classList.contains('d-none');
        formEl.classList.toggle('d-none', !isHidden);
        triggerEl.classList.toggle('d-none', isHidden);
    }

    function syncEditDecisionFields(selectEl) {
        const id = selectEl.dataset.id;
        const approveBox = document.getElementById('edit-approve-note-' + id);
        const rejectBox = document.getElementById('edit-reject-reason-' + id);
        if (!approveBox || !rejectBox) return;

        const isRejected = selectEl.value === 'rejected';
        rejectBox.classList.toggle('d-none', !isRejected);
        approveBox.classList.toggle('d-none', isRejected);

        const reasonSelect = rejectBox.querySelector('select[name="rejection_reason"]');
        if (reasonSelect) {
            reasonSelect.required = isRejected;
        }
    }

    document.addEventListener('click', function(event) {
        const rejectBtn = event.target.closest('.js-toggle-reject');
        if (rejectBtn) {
            toggleRejectBox(rejectBtn.dataset.id);
            return;
        }

        const editBtn = event.target.closest('.js-toggle-edit');
        if (editBtn) {
            toggleEditBox(editBtn.dataset.id);
        }
    });

    document.addEventListener('change', function(event) {
        const decisionSelect = event.target.closest('.js-decision-select');
        if (!decisionSelect) return;
        syncEditDecisionFields(decisionSelect);
    });
    </script>
</div>
@endsection