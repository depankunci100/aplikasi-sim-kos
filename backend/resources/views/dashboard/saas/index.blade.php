@extends('layouts.app')

@section('title', 'Command Center Master Admin SaaS')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <span class="sk-badge-master mb-1"><i class="bi bi-shield-fill-check"></i> Master Admin SaaS</span>
        <h3 class="fw-bold mb-1">Command Center Platform SaaS</h3>
        <p class="text-muted small mb-0">Kelola pemilik kos (tenant SaaS), persetujuan upgrade paket Free → Pro, dan kurasi izin tayang Marketplace.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('dashboard.saas.marketplace') }}" class="btn btn-sm btn-primary-teal rounded-3">
            <i class="bi bi-shop-window me-1"></i> Antrean Marketplace ({{ $stats['pending_marketplace'] }})
        </a>
        <a href="{{ route('dashboard.saas.upgrades') }}" class="btn btn-sm btn-outline-teal rounded-3">
            <i class="bi bi-rocket-takeoff me-1"></i> Antrean Upgrade ({{ $stats['pending_upgrades'] }})
        </a>
    </div>
</div>

<!-- SaaS KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card sk-stat-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Total Owner SaaS</div>
                    <h3 class="fw-bold my-1">{{ $stats['total_owners'] }}</h3>
                    <div class="small text-muted">
                        <span class="text-success fw-semibold">{{ $stats['pro_owners'] }} Pro</span> • {{ $stats['free_owners'] }} Free
                    </div>
                </div>
                <span class="sk-stat-icon bg-teal-subtle"><i class="bi bi-people-fill"></i></span>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card sk-stat-card p-3 h-100 {{ $stats['pending_marketplace'] > 0 ? 'border-warning' : '' }}">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Izin Marketplace Pending</div>
                    <h3 class="fw-bold my-1 text-warning">{{ $stats['pending_marketplace'] }}</h3>
                    <a href="{{ route('dashboard.saas.marketplace', ['status' => 'pending']) }}" class="small text-decoration-none fw-semibold">
                        Tinjau Properti <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
                <span class="sk-stat-icon bg-warning-subtle text-warning"><i class="bi bi-shop-window"></i></span>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card sk-stat-card p-3 h-100 {{ $stats['pending_upgrades'] > 0 ? 'border-danger' : '' }}">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Pengajuan Upgrade Pro</div>
                    <h3 class="fw-bold my-1 text-danger">{{ $stats['pending_upgrades'] }}</h3>
                    <a href="{{ route('dashboard.saas.upgrades', ['status' => 'pending']) }}" class="small text-decoration-none fw-semibold">
                        Proses Upgrade <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
                <span class="sk-stat-icon bg-danger-subtle text-danger"><i class="bi bi-rocket-takeoff-fill"></i></span>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card sk-stat-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Properti Tayang / Total</div>
                    <h3 class="fw-bold my-1 text-primary-teal">{{ $stats['approved_marketplace'] }} / {{ $stats['total_properties'] }}</h3>
                    <div class="small text-muted">{{ $stats['total_rooms'] }} total kamar terdaftar</div>
                </div>
                <span class="sk-stat-icon bg-success-subtle text-success"><i class="bi bi-patch-check-fill"></i></span>
            </div>
        </div>
    </div>
</div>

<!-- Dual Action Queues -->
<div class="row g-4">
    <!-- Pending Marketplace Queue -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="bi bi-shop text-warning me-2"></i>Menunggu Izin Tayang Marketplace</h6>
                <a href="{{ route('dashboard.saas.marketplace') }}" class="btn btn-sm btn-outline-secondary rounded-3">Semua</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Properti</th>
                            <th>Owner</th>
                            <th>Kamar</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pendingProperties as $prop)
                            <tr>
                                <td>
                                    <div class="fw-semibold small">{{ $prop->name }}</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">{{ $prop->city }} • {{ $prop->code }}</div>
                                </td>
                                <td class="small">{{ $prop->owner?->name ?? '-' }}</td>
                                <td><span class="badge bg-body-secondary text-body">{{ $prop->rooms_count }}</span></td>
                                <td class="text-end">
                                    <form action="{{ route('dashboard.saas.marketplace.approve', $prop) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success rounded-3 py-1 px-2">
                                            <i class="bi bi-check-lg"></i> Setujui
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4 small">Tidak ada pengajuan marketplace yang tertunda.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Pending Upgrade Requests -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0"><i class="bi bi-rocket-takeoff text-primary-teal me-2"></i>Pengajuan Upgrade Paket Terbaru</h6>
                <a href="{{ route('dashboard.saas.upgrades') }}" class="btn btn-sm btn-outline-secondary rounded-3">Semua</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Owner</th>
                            <th>Paket</th>
                            <th>Nominal</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pendingUpgrades as $req)
                            <tr>
                                <td>
                                    <div class="fw-semibold small">{{ $req->user?->name }}</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">{{ $req->user?->email }}</div>
                                </td>
                                <td class="small">
                                    <span class="sk-badge-pro">{{ $req->requestedPlan?->name }}</span>
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $req->billing_cycle === 'yearly' ? 'Tahunan' : 'Bulanan' }}</div>
                                </td>
                                <td class="small fw-semibold">Rp {{ number_format($req->amount, 0, ',', '.') }}</td>
                                <td class="text-end">
                                    <form action="{{ route('dashboard.saas.upgrades.approve', $req) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success rounded-3 py-1 px-2">
                                            <i class="bi bi-check-lg"></i> Aktifkan
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4 small">Tidak ada pengajuan upgrade yang tertunda.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
