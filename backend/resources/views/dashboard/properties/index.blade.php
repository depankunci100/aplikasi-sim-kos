@extends('layouts.app')

@section('title', 'Master Properti & Izin Marketplace')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Master Properti & Status Marketplace</h3>
        <p class="text-muted small mb-0">
            Kelola properti kos/guesthouse Anda. Properti hanya akan tampil di halaman depan Marketplace setelah mendapat persetujuan Master Admin.
        </p>
    </div>
    <div class="d-flex align-items-center gap-2">
        @if(!$usage['is_master_admin'] && $usage['max_properties'] !== null)
            <span class="badge bg-body-secondary text-body px-3 py-2 rounded-3">
                Kuota Properti: <strong>{{ $usage['properties_count'] }} / {{ $usage['max_properties'] }}</strong>
            </span>
        @endif

        @if(auth()->user()->hasRole('master_admin', 'owner'))
            @if($usage['can_add_property'])
                <button type="button" class="btn btn-primary-teal rounded-3" data-bs-toggle="offcanvas" data-bs-target="#createPropertyDrawer">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Properti
                </button>
            @else
                <a href="{{ route('dashboard.subscription.index') }}" class="btn btn-warning rounded-3 fw-semibold">
                    <i class="bi bi-lock-fill me-1"></i> Kuota Penuh — Upgrade Pro
                </a>
            @endif
        @endif
    </div>
</div>

<!-- Filter Bar -->
<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" action="{{ route('dashboard.properties.index') }}" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small text-muted mb-1">Cari Properti</label>
                <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Nama, kode, atau kota...">
            </div>
            <div class="col-md-4">
                <label class="form-label small text-muted mb-1">Status Marketplace</label>
                <select name="marketplace_status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    <option value="approved" {{ request('marketplace_status') === 'approved' ? 'selected' : '' }}>Tayang di Marketplace</option>
                    <option value="pending" {{ request('marketplace_status') === 'pending' ? 'selected' : '' }}>Menunggu Izin Master Admin</option>
                    <option value="draft" {{ request('marketplace_status') === 'draft' ? 'selected' : '' }}>Draft (Belum Diajukan)</option>
                    <option value="rejected" {{ request('marketplace_status') === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary-teal flex-grow-1">
                    <i class="bi bi-search me-1"></i> Filter
                </button>
                <a href="{{ route('dashboard.properties.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Properties Grid -->
<div class="row g-4">
    @forelse($properties as $property)
        @php
            $statusBadge = match($property->marketplace_status) {
                'approved' => 'text-bg-success',
                'pending' => 'text-bg-warning',
                'rejected' => 'text-bg-danger',
                default => 'text-bg-secondary',
            };
        @endphp
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                        <div>
                            <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                <span class="badge bg-teal-subtle">{{ strtoupper($property->type) }}</span>
                                <span class="small text-muted fw-semibold">{{ $property->code }}</span>
                                @if(!$property->is_active)
                                    <span class="badge text-bg-dark">Nonaktif</span>
                                @endif
                            </div>
                            <h5 class="fw-bold mb-1">{{ $property->name }}</h5>
                            <div class="text-muted small">
                                <i class="bi bi-geo-alt-fill text-danger me-1"></i>
                                {{ $property->address }} — <strong>{{ $property->city }}</strong>
                            </div>
                        </div>
                        <span class="badge {{ $statusBadge }} px-2 py-1 rounded-pill">
                            {{ $property->marketplaceStatusLabel() }}
                        </span>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-4">
                            <div class="p-2 rounded-3 bg-body-tertiary text-center">
                                <div class="text-muted" style="font-size: 0.72rem;">Total Kamar</div>
                                <div class="fw-bold">{{ $property->rooms_count }}</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 rounded-3 bg-body-tertiary text-center">
                                <div class="text-muted" style="font-size: 0.72rem;">Kamar Aktif</div>
                                <div class="fw-bold text-primary-teal">{{ $property->active_rooms_count }}</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 rounded-3 bg-body-tertiary text-center">
                                <div class="text-muted" style="font-size: 0.72rem;">Kebijakan DP</div>
                                <div class="fw-bold small">{{ $property->dp_required ? 'Wajib DP' : 'Opsional' }}</div>
                            </div>
                        </div>
                    </div>

                    @if($property->owner)
                        <div class="small text-muted mb-2">
                            <i class="bi bi-person-badge me-1"></i> Owner: <strong>{{ $property->owner->name }}</strong>
                        </div>
                    @endif

                    @if($property->marketplace_status === 'rejected' && $property->marketplace_rejection_reason)
                        <div class="alert alert-danger py-2 px-3 small rounded-3 mb-3">
                            <strong>Alasan Penolakan:</strong> {{ $property->marketplace_rejection_reason }}
                        </div>
                    @elseif($property->marketplace_status === 'pending')
                        <div class="alert alert-warning py-2 px-3 small rounded-3 mb-3">
                            <i class="bi bi-hourglass-split me-1"></i>
                            Diajukan {{ $property->marketplace_submitted_at?->diffForHumans() }}. Menunggu verifikasi Master Admin agar tampil di halaman depan.
                        </div>
                    @elseif($property->marketplace_status === 'approved')
                        <div class="alert alert-success py-2 px-3 small rounded-3 mb-3">
                            <i class="bi bi-patch-check-fill me-1"></i>
                            Disetujui Master Admin & sedang tayang di Marketplace Publik.
                        </div>
                    @else
                        <div class="alert alert-secondary py-2 px-3 small rounded-3 mb-3">
                            <i class="bi bi-eye-slash me-1"></i>
                            Belum tayang di Marketplace Publik. Klik <strong>Ajukan Tayang Marketplace</strong> jika properti sudah siap.
                        </div>
                    @endif

                    <div class="mt-auto pt-3 border-top d-flex flex-wrap gap-2 justify-content-between align-items-center">
                        <div class="d-flex flex-wrap gap-2">
                            @if(in_array($property->marketplace_status, ['draft', 'rejected']))
                                <form action="{{ route('dashboard.properties.submit-marketplace', $property) }}" method="POST" class="m-0">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-primary-teal rounded-3">
                                        <i class="bi bi-send-check me-1"></i> Ajukan Tayang Marketplace
                                    </button>
                                </form>
                            @elseif(in_array($property->marketplace_status, ['pending', 'approved']))
                                <form action="{{ route('dashboard.properties.withdraw-marketplace', $property) }}" method="POST" class="m-0">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-secondary rounded-3">
                                        <i class="bi bi-eye-slash me-1"></i> Tarik ke Draft
                                    </button>
                                </form>
                            @endif
                        </div>

                        <button type="button" class="btn btn-sm btn-outline-teal rounded-3" data-bs-toggle="offcanvas" data-bs-target="#editPropertyDrawer{{ $property->id }}">
                            <i class="bi bi-pencil-square me-1"></i> Edit Properti
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Property Drawer -->
        <div class="offcanvas offcanvas-end drawer-md" tabindex="-1" id="editPropertyDrawer{{ $property->id }}">
            <div class="offcanvas-header">
                <h5 class="offcanvas-title fw-bold">Edit Properti: {{ $property->name }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
            </div>
            <form action="{{ route('dashboard.properties.update', $property) }}" method="POST" class="d-flex flex-column h-100">
                @csrf
                @method('PUT')
                <div class="offcanvas-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Properti</label>
                        <input type="text" name="name" class="form-control" value="{{ $property->name }}" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Jenis</label>
                            <select name="type" class="form-select" required>
                                <option value="kos" {{ $property->type === 'kos' ? 'selected' : '' }}>Kos</option>
                                <option value="guesthouse" {{ $property->type === 'guesthouse' ? 'selected' : '' }}>Guesthouse</option>
                                <option value="hybrid" {{ $property->type === 'hybrid' ? 'selected' : '' }}>Hybrid</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Kota</label>
                            <input type="text" name="city" class="form-control" value="{{ $property->city }}" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Alamat Lengkap</label>
                        <textarea name="address" class="form-control" rows="2" required>{{ $property->address }}</textarea>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Provinsi</label>
                            <input type="text" name="province" class="form-control" value="{{ $property->province }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Telepon / WA</label>
                            <input type="text" name="phone" class="form-control" value="{{ $property->phone }}">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Fasilitas Umum (pisahkan dengan koma)</label>
                        <input type="text" name="facilities" class="form-control" value="{{ is_array($property->facilities) ? implode(', ', $property->facilities) : '' }}" placeholder="WiFi, Parkir, CCTV, Dapur">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Peraturan Kos</label>
                        <textarea name="rules" class="form-control" rows="2">{{ $property->rules }}</textarea>
                    </div>
                    <hr>
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="dp_required" value="1" id="dpReq{{ $property->id }}" {{ $property->dp_required ? 'checked' : '' }}>
                        <label class="form-check-label small fw-semibold" for="dpReq{{ $property->id }}">Wajib Uang Muka (DP) saat Booking</label>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Tipe DP</label>
                            <select name="dp_type" class="form-select form-select-sm">
                                <option value="percentage" {{ $property->dp_type === 'percentage' ? 'selected' : '' }}>Persentase (%)</option>
                                <option value="fixed" {{ $property->dp_type === 'fixed' ? 'selected' : '' }}>Nominal Tetap (Rp)</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Persentase DP (%)</label>
                            <input type="number" name="dp_percentage" class="form-control form-control-sm" value="{{ $property->dp_percentage ?? 30 }}" min="0" max="100">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Nominal DP (Rp)</label>
                            <input type="number" name="dp_amount" class="form-control form-control-sm" value="{{ $property->dp_amount ?? 0 }}" min="0">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Default Deposit (Rp)</label>
                            <input type="number" name="deposit_amount" class="form-control form-control-sm" value="{{ $property->deposit_amount ?? 0 }}" min="0">
                        </div>
                    </div>
                </div>
                <div class="offcanvas-footer">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="offcanvas">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary-teal">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    @empty
        <div class="col-12">
            <div class="card p-5 text-center">
                <i class="bi bi-buildings fs-1 text-muted mb-2"></i>
                <h5 class="fw-bold">Belum Ada Properti</h5>
                <p class="text-muted small mb-0">Tambahkan properti kos/guesthouse Anda untuk mulai mengelola kamar.</p>
            </div>
        </div>
    @endforelse
</div>

@if($properties->hasPages())
    <div class="mt-4">{{ $properties->links() }}</div>
@endif

<!-- Create Property Drawer -->
@if(auth()->user()->hasRole('master_admin', 'owner') && $usage['can_add_property'])
<div class="offcanvas offcanvas-end drawer-md" tabindex="-1" id="createPropertyDrawer">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title fw-bold">Tambah Properti Baru</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <form action="{{ route('dashboard.properties.store') }}" method="POST" class="d-flex flex-column h-100">
        @csrf
        <div class="offcanvas-body">
            <div class="mb-3">
                <label class="form-label small fw-semibold">Nama Properti</label>
                <input type="text" name="name" class="form-control" required placeholder="Contoh: Kos Melati Cabang 2">
            </div>
            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="form-label small fw-semibold">Jenis</label>
                    <select name="type" class="form-select" required>
                        <option value="kos">Kos</option>
                        <option value="guesthouse">Guesthouse</option>
                        <option value="hybrid" selected>Hybrid</option>
                    </select>
                </div>
                <div class="col-6">
                    <label class="form-label small fw-semibold">Kota</label>
                    <input type="text" name="city" class="form-control" required placeholder="Malang">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Alamat Lengkap</label>
                <textarea name="address" class="form-control" rows="2" required></textarea>
            </div>
            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label class="form-label small fw-semibold">Provinsi</label>
                    <input type="text" name="province" class="form-control" placeholder="Jawa Timur">
                </div>
                <div class="col-6">
                    <label class="form-label small fw-semibold">Telepon / WA</label>
                    <input type="text" name="phone" class="form-control" placeholder="0812xxxxxxxx">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Fasilitas Umum (pisahkan dengan koma)</label>
                <input type="text" name="facilities" class="form-control" placeholder="WiFi 100Mbps, Parkir, CCTV, Dapur Bersama">
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Peraturan Kos</label>
                <textarea name="rules" class="form-control" rows="2"></textarea>
            </div>
        </div>
        <div class="offcanvas-footer">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="offcanvas">Batal</button>
            <button type="submit" class="btn btn-sm btn-primary-teal">Simpan Properti</button>
        </div>
    </form>
</div>
@endif
@endsection
