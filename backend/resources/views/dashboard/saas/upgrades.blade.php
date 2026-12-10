@extends('layouts.app')

@section('title', 'Pengajuan Upgrade SaaS — Master Admin')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <span class="sk-badge-master mb-1"><i class="bi bi-shield-fill-check"></i> Master Admin SaaS</span>
        <h3 class="fw-bold mb-1">Antrean Pengajuan Upgrade Paket</h3>
        <p class="text-muted small mb-0">Verifikasi pembayaran & setujui upgrade Owner dari paket Free ke Pro.</p>
    </div>
</div>

<div class="d-flex flex-wrap gap-2 mb-4">
    <a href="{{ route('dashboard.saas.upgrades', ['status' => 'pending']) }}" class="btn btn-sm rounded-pill {{ $status === 'pending' ? 'btn-warning fw-bold' : 'btn-outline-secondary' }}">
        Menunggu <span class="badge bg-dark bg-opacity-25 ms-1">{{ $counts['pending'] }}</span>
    </a>
    <a href="{{ route('dashboard.saas.upgrades', ['status' => 'approved']) }}" class="btn btn-sm rounded-pill {{ $status === 'approved' ? 'btn-success fw-bold' : 'btn-outline-secondary' }}">
        Disetujui <span class="badge bg-dark bg-opacity-25 ms-1">{{ $counts['approved'] }}</span>
    </a>
    <a href="{{ route('dashboard.saas.upgrades', ['status' => 'rejected']) }}" class="btn btn-sm rounded-pill {{ $status === 'rejected' ? 'btn-danger fw-bold' : 'btn-outline-secondary' }}">
        Ditolak <span class="badge bg-dark bg-opacity-25 ms-1">{{ $counts['rejected'] }}</span>
    </a>
    <a href="{{ route('dashboard.saas.upgrades', ['status' => 'all']) }}" class="btn btn-sm rounded-pill {{ $status === 'all' ? 'btn-primary-teal fw-bold' : 'btn-outline-secondary' }}">
        Semua
    </a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Owner</th>
                    <th>Upgrade Paket</th>
                    <th>Nominal & Referensi</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($requests as $req)
                    <tr>
                        <td>
                            <div class="fw-bold">{{ $req->user?->name }}</div>
                            <div class="small text-muted">{{ $req->user?->email }} • {{ $req->user?->phone }}</div>
                        </td>
                        <td>
                            <span class="sk-badge-free">{{ $req->currentPlan?->name ?? 'Free' }}</span>
                            <i class="bi bi-arrow-right mx-1 text-muted"></i>
                            <span class="sk-badge-pro">{{ $req->requestedPlan?->name }}</span>
                            <div class="small text-muted mt-1">Siklus: {{ $req->billing_cycle === 'yearly' ? 'Tahunan' : 'Bulanan' }}</div>
                        </td>
                        <td>
                            <div class="fw-bold text-primary-teal">Rp {{ number_format($req->amount, 0, ',', '.') }}</div>
                            <div class="small text-muted">Ref: {{ $req->payment_reference ?: '-' }}</div>
                            @if($req->payment_notes)
                                <div class="small text-muted">{{ $req->payment_notes }}</div>
                            @endif
                        </td>
                        <td>
                            @if($req->status === 'approved')
                                <span class="badge text-bg-success rounded-pill">Disetujui</span>
                            @elseif($req->status === 'rejected')
                                <span class="badge text-bg-danger rounded-pill">Ditolak</span>
                            @else
                                <span class="badge text-bg-warning rounded-pill">Menunggu</span>
                            @endif
                            @if($req->admin_notes)
                                <div class="small text-muted mt-1">{{ $req->admin_notes }}</div>
                            @endif
                        </td>
                        <td class="small text-muted">{{ $req->created_at->format('d M Y H:i') }}</td>
                        <td class="text-end">
                            @if($req->status === 'pending')
                                <div class="d-inline-flex gap-1">
                                    <form action="{{ route('dashboard.saas.upgrades.approve', $req) }}" method="POST" class="m-0">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success rounded-3">
                                            <i class="bi bi-check-lg me-1"></i> Setujui & Aktifkan
                                        </button>
                                    </form>
                                    <button type="button" class="btn btn-sm btn-outline-danger rounded-3" data-bs-toggle="modal" data-bs-target="#rejectUpgradeModal{{ $req->id }}">
                                        Tolak
                                    </button>
                                </div>

                                <div class="modal fade" id="rejectUpgradeModal{{ $req->id }}" tabindex="-1">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content rounded-4">
                                            <div class="modal-header">
                                                <h6 class="modal-title fw-bold">Tolak Pengajuan Upgrade: {{ $req->user?->name }}</h6>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form action="{{ route('dashboard.saas.upgrades.reject', $req) }}" method="POST">
                                                @csrf
                                                <div class="modal-body text-start">
                                                    <label class="form-label small fw-semibold">Alasan Penolakan</label>
                                                    <textarea name="admin_notes" class="form-control" rows="3" required placeholder="Contoh: Bukti transfer belum diterima."></textarea>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-sm btn-danger">Tolak</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <span class="small text-muted">Diproses {{ $req->reviewed_at?->format('d M Y') }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">Tidak ada pengajuan upgrade pada status ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($requests->hasPages())
        <div class="card-footer">{{ $requests->links() }}</div>
    @endif
</div>
@endsection
