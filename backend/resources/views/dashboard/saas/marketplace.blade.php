@extends('layouts.app')

@section('title', 'Izin Tayang Marketplace — Master Admin')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <span class="sk-badge-master mb-1"><i class="bi bi-shield-fill-check"></i> Master Admin SaaS</span>
        <h3 class="fw-bold mb-1">Persetujuan Tayang Marketplace</h3>
        <p class="text-muted small mb-0">Hanya properti berstatus <strong>Disetujui (Approved)</strong> yang tampil pada halaman depan Marketplace publik.</p>
    </div>
    <a href="{{ route('public.catalog') }}" target="_blank" class="btn btn-sm btn-outline-teal rounded-3">
        <i class="bi bi-box-arrow-up-right me-1"></i> Lihat Marketplace Publik
    </a>
</div>

<!-- Status Filter Tabs -->
<div class="d-flex flex-wrap gap-2 mb-4">
    <a href="{{ route('dashboard.saas.marketplace', ['status' => 'pending']) }}" class="btn btn-sm rounded-pill {{ $status === 'pending' ? 'btn-warning fw-bold' : 'btn-outline-secondary' }}">
        Menunggu Izin <span class="badge bg-dark bg-opacity-25 ms-1">{{ $counts['pending'] }}</span>
    </a>
    <a href="{{ route('dashboard.saas.marketplace', ['status' => 'approved']) }}" class="btn btn-sm rounded-pill {{ $status === 'approved' ? 'btn-success fw-bold' : 'btn-outline-secondary' }}">
        Tayang (Approved) <span class="badge bg-dark bg-opacity-25 ms-1">{{ $counts['approved'] }}</span>
    </a>
    <a href="{{ route('dashboard.saas.marketplace', ['status' => 'rejected']) }}" class="btn btn-sm rounded-pill {{ $status === 'rejected' ? 'btn-danger fw-bold' : 'btn-outline-secondary' }}">
        Ditolak <span class="badge bg-dark bg-opacity-25 ms-1">{{ $counts['rejected'] }}</span>
    </a>
    <a href="{{ route('dashboard.saas.marketplace', ['status' => 'draft']) }}" class="btn btn-sm rounded-pill {{ $status === 'draft' ? 'btn-secondary fw-bold' : 'btn-outline-secondary' }}">
        Draft <span class="badge bg-dark bg-opacity-25 ms-1">{{ $counts['draft'] }}</span>
    </a>
    <a href="{{ route('dashboard.saas.marketplace', ['status' => 'all']) }}" class="btn btn-sm rounded-pill {{ $status === 'all' ? 'btn-primary-teal fw-bold' : 'btn-outline-secondary' }}">
        Semua
    </a>
</div>

<div class="card">
    <div class="card-header py-3">
        <form method="GET" action="{{ route('dashboard.saas.marketplace') }}" class="d-flex gap-2" style="max-width: 420px;">
            <input type="hidden" name="status" value="{{ $status }}">
            <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Cari nama properti, kota, atau kode...">
            <button type="submit" class="btn btn-sm btn-primary-teal">Cari</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Properti</th>
                    <th>Owner</th>
                    <th>Kamar Aktif</th>
                    <th>Status Marketplace</th>
                    <th>Diajukan</th>
                    <th class="text-end">Keputusan Master Admin</th>
                </tr>
            </thead>
            <tbody>
                @forelse($properties as $prop)
                    @php
                        $badgeClass = match($prop->marketplace_status) {
                            'approved' => 'text-bg-success',
                            'pending' => 'text-bg-warning',
                            'rejected' => 'text-bg-danger',
                            default => 'text-bg-secondary',
                        };
                    @endphp
                    <tr>
                        <td>
                            <div class="fw-bold">{{ $prop->name }}</div>
                            <div class="small text-muted">{{ $prop->code }} • {{ $prop->city }} • {{ strtoupper($prop->type) }}</div>
                            @if($prop->marketplace_rejection_reason)
                                <div class="small text-danger mt-1">Alasan tolak: {{ $prop->marketplace_rejection_reason }}</div>
                            @endif
                        </td>
                        <td>
                            <div class="small fw-semibold">{{ $prop->owner?->name ?? 'Belum terhubung' }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">{{ $prop->owner?->email }}</div>
                        </td>
                        <td>
                            <span class="badge bg-teal-subtle">{{ $prop->active_rooms_count }} / {{ $prop->rooms_count }} Kamar</span>
                        </td>
                        <td>
                            <span class="badge {{ $badgeClass }} rounded-pill">{{ $prop->marketplaceStatusLabel() }}</span>
                        </td>
                        <td class="small text-muted">
                            {{ $prop->marketplace_submitted_at ? $prop->marketplace_submitted_at->format('d M Y H:i') : '-' }}
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex flex-wrap gap-1 justify-content-end">
                                @if($prop->marketplace_status !== 'approved')
                                    <form action="{{ route('dashboard.saas.marketplace.approve', $prop) }}" method="POST" class="m-0">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success rounded-3">
                                            <i class="bi bi-check-circle me-1"></i> Izinkan Tayang
                                        </button>
                                    </form>
                                @endif

                                @if($prop->marketplace_status === 'approved')
                                    <form action="{{ route('dashboard.saas.marketplace.unpublish', $prop) }}" method="POST" class="m-0">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-warning rounded-3">
                                            <i class="bi bi-eye-slash me-1"></i> Tarik Tayangan
                                        </button>
                                    </form>
                                @endif

                                @if($prop->marketplace_status !== 'rejected')
                                    <button type="button" class="btn btn-sm btn-outline-danger rounded-3" data-bs-toggle="modal" data-bs-target="#rejectMarketplaceModal{{ $prop->id }}">
                                        <i class="bi bi-x-circle me-1"></i> Tolak
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>

                    <!-- Reject Modal -->
                    <div class="modal fade" id="rejectMarketplaceModal{{ $prop->id }}" tabindex="-1">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content rounded-4">
                                <div class="modal-header">
                                    <h6 class="modal-title fw-bold">Tolak Tayang Marketplace: {{ $prop->name }}</h6>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <form action="{{ route('dashboard.saas.marketplace.reject', $prop) }}" method="POST">
                                    @csrf
                                    <div class="modal-body">
                                        <label class="form-label small fw-semibold">Alasan Penolakan (akan dilihat Owner)</label>
                                        <textarea name="rejection_reason" class="form-control" rows="3" required placeholder="Contoh: Alamat dan fasilitas properti belum lengkap, atau belum ada kamar aktif."></textarea>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" class="btn btn-sm btn-danger">Tolak Pengajuan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">Tidak ada properti pada kategori ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($properties->hasPages())
        <div class="card-footer">{{ $properties->links() }}</div>
    @endif
</div>
@endsection
