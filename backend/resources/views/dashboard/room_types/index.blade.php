@extends('layouts.app')

@section('title', 'Master Tipe Kamar — SewaHunian')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Master Tipe Kamar</h3>
        <p class="text-muted small mb-0">Kelola kategori tipe kamar, tarif dasar (bulanan/harian/tahunan), kapasitas, dan fasilitas bawaan.</p>
    </div>
    <button type="button" class="btn btn-primary-teal rounded-3 px-3" data-bs-toggle="modal" data-bs-target="#createRoomTypeModal">
        <i class="bi bi-plus-circle me-1"></i> Tambah Tipe Kamar
    </button>
</div>

{{-- KPI Summary --}}
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card sk-stat-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Total Tipe Kamar</div>
                    <h3 class="fw-bold my-1 text-primary-teal">{{ $summary['total_types'] }}</h3>
                    <div class="small text-muted">Tipe kamar aktif terdaftar</div>
                </div>
                <span class="sk-stat-icon bg-teal-subtle"><i class="bi bi-tags-fill"></i></span>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card sk-stat-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Total Kamar Terhubung</div>
                    <h3 class="fw-bold my-1">{{ $summary['total_rooms'] }}</h3>
                    <div class="small text-muted">Unit kamar mewarisi spesifikasi tipe</div>
                </div>
                <span class="sk-stat-icon bg-primary-subtle text-primary"><i class="bi bi-door-open-fill"></i></span>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card sk-stat-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Rata-rata Tarif Bulanan</div>
                    <h4 class="fw-bold my-1 text-success">Rp {{ number_format((float) $summary['avg_monthly'], 0, ',', '.') }}</h4>
                    <div class="small text-muted">Tarif dasar bulanan rata-rata</div>
                </div>
                <span class="sk-stat-icon bg-success-subtle text-success"><i class="bi bi-cash-stack"></i></span>
            </div>
        </div>
    </div>
</div>

{{-- Filter Bar --}}
<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" action="{{ route('dashboard.room-types.index') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold text-muted mb-1">Cabang Properti</label>
                <select name="property_id" class="form-select form-select-sm">
                    <option value="">Semua Properti</option>
                    @foreach($properties as $prop)
                        <option value="{{ $prop->id }}" {{ request('property_id') == $prop->id ? 'selected' : '' }}>
                            {{ $prop->name }} ({{ $prop->city }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label small fw-semibold text-muted mb-1">Cari Tipe Kamar</label>
                <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Nama tipe atau deskripsi...">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary-teal flex-grow-1">
                    <i class="bi bi-funnel me-1"></i> Filter
                </button>
                <a href="{{ route('dashboard.room-types.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

{{-- Room Types Table --}}
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Nama Tipe & Properti</th>
                    <th>Spesifikasi & Fasilitas</th>
                    <th>Unit Kamar</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($roomTypes as $rt)
                    <tr>
                        <td>
                            <div class="fw-bold">{{ $rt->name }}</div>
                            <div class="small text-muted">{{ $rt->property?->name ?? '-' }} • {{ $rt->property?->city ?? '' }}</div>
                            @if($rt->description)
                                <div class="small text-muted text-truncate mt-1" style="max-width: 320px;" title="{{ $rt->description }}">{{ $rt->description }}</div>
                            @endif
                        </td>
                        <td>
                            <div class="small text-muted mb-1">
                                <i class="bi bi-aspect-ratio me-1"></i>{{ $rt->size_m2 ? $rt->size_m2 . ' m²' : '-' }}
                                &bull;
                                <i class="bi bi-people me-1"></i>Maks {{ $rt->max_occupants ?? 1 }} org
                            </div>
                            @if(!empty($rt->facilities) && is_array($rt->facilities))
                                <div class="d-flex flex-wrap gap-1">
                                    @foreach(array_slice($rt->facilities, 0, 4) as $fac)
                                        <span class="badge bg-body-secondary text-body border" style="font-size: 0.7rem;">{{ $fac }}</span>
                                    @endforeach
                                    @if(count($rt->facilities) > 4)
                                        <span class="badge bg-body-secondary text-muted" style="font-size: 0.7rem;">+{{ count($rt->facilities) - 4 }}</span>
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-teal-subtle">{{ $rt->rooms_count }} Kamar</span>
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-3" data-bs-toggle="modal" data-bs-target="#editRoomTypeModal{{ $rt->id }}" title="Edit Tipe Kamar">
                                    <i class="bi bi-pencil"></i> Edit
                                </button>
                                <form action="{{ route('dashboard.room-types.destroy', $rt->id) }}" method="POST" class="m-0" onsubmit="return confirm('Hapus tipe kamar {{ addslashes($rt->name) }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-3" {{ $rt->rooms_count > 0 ? 'disabled title="Masih digunakan oleh kamar aktif"' : 'title="Hapus Tipe Kamar"' }}>
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center text-muted py-5">
                            <i class="bi bi-tags fs-1 d-block mb-2"></i>
                            Belum ada tipe kamar terdaftar. Klik <strong>Tambah Tipe Kamar</strong> untuk membuat tipe baru.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($roomTypes->hasPages())
        <div class="card-footer">{{ $roomTypes->links() }}</div>
    @endif
</div>

{{-- Modal Tambah Tipe Kamar --}}
<div class="modal fade" id="createRoomTypeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header text-white border-0 py-3 px-4" style="background: linear-gradient(135deg, #102B5C 0%, #1769D2 100%);">
                <h5 class="modal-title fw-bold text-white mb-0">
                    <i class="bi bi-plus-circle me-2" style="color: #FF8500;"></i>Tambah Tipe Kamar Baru
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form action="{{ route('dashboard.room-types.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Cabang Properti <span class="text-danger">*</span></label>
                            <select name="property_id" class="form-select form-select-sm" required>
                                @foreach($properties as $prop)
                                    <option value="{{ $prop->id }}">{{ $prop->name }} ({{ $prop->city }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nama Tipe Kamar <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control form-control-sm" placeholder="Contoh: Kamar VIP AC, Standar Putra" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Tarif Bulanan (Rp) <span class="text-danger">*</span></label>
                            <input type="text" inputmode="numeric" name="base_price_monthly" class="form-control form-control-sm js-rt-rupiah" placeholder="Contoh: 1.500.000" autocomplete="off" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Tarif 3 Bulanan (Rp)</label>
                            <input type="text" inputmode="numeric" name="base_price_quarterly" class="form-control form-control-sm js-rt-rupiah" value="0" placeholder="Contoh: 4.200.000" autocomplete="off">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Tarif 6 Bulanan (Rp)</label>
                            <input type="text" inputmode="numeric" name="base_price_semiannual" class="form-control form-control-sm js-rt-rupiah" value="0" placeholder="Contoh: 8.100.000" autocomplete="off">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Tarif Harian (Rp)</label>
                            <input type="text" inputmode="numeric" name="base_price_daily" class="form-control form-control-sm js-rt-rupiah" value="0" placeholder="Contoh: 150.000" autocomplete="off">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Tarif Tahunan (Rp)</label>
                            <input type="text" inputmode="numeric" name="base_price_yearly" class="form-control form-control-sm js-rt-rupiah" value="0" placeholder="Contoh: 16.500.000" autocomplete="off">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Luas Kamar (m²)</label>
                            <input type="number" step="0.5" min="1" name="size_m2" class="form-control form-control-sm" placeholder="Contoh: 12">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Maks. Penghuni (Orang)</label>
                            <input type="number" min="1" max="20" name="max_occupants" class="form-control form-control-sm" value="1">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Fasilitas Bawaan (pisahkan dengan koma)</label>
                            <input type="text" name="facilities_text" class="form-control form-control-sm" placeholder="Contoh: AC, WiFi, Kamar Mandi Dalam, Kasur Springbed, Lemari">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Deskripsi Singkat</label>
                            <textarea name="description" class="form-control form-control-sm" rows="2" placeholder="Keterangan tambahan mengenai tipe kamar ini..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top py-3 px-4">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary-teal rounded-3 px-3">
                        <i class="bi bi-check-lg me-1"></i> Simpan Tipe Kamar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modals Edit Tipe Kamar --}}
@foreach($roomTypes as $rt)
<div class="modal fade" id="editRoomTypeModal{{ $rt->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header text-white border-0 py-3 px-4" style="background: linear-gradient(135deg, #102B5C 0%, #1769D2 100%);">
                <h5 class="modal-title fw-bold text-white mb-0">
                    <i class="bi bi-pencil-square me-2" style="color: #FF8500;"></i>Edit Tipe Kamar: {{ $rt->name }}
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form action="{{ route('dashboard.room-types.update', $rt->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-4 text-start">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Cabang Properti <span class="text-danger">*</span></label>
                            <select name="property_id" class="form-select form-select-sm" required>
                                @foreach($properties as $prop)
                                    <option value="{{ $prop->id }}" {{ $rt->property_id == $prop->id ? 'selected' : '' }}>
                                        {{ $prop->name }} ({{ $prop->city }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nama Tipe Kamar <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control form-control-sm" value="{{ $rt->name }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Tarif Bulanan (Rp) <span class="text-danger">*</span></label>
                            <input type="text" inputmode="numeric" name="base_price_monthly" class="form-control form-control-sm js-rt-rupiah" value="{{ number_format((float) $rt->base_price_monthly, 0, ',', '.') }}" autocomplete="off" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Tarif 3 Bulanan (Rp)</label>
                            <input type="text" inputmode="numeric" name="base_price_quarterly" class="form-control form-control-sm js-rt-rupiah" value="{{ number_format((float) ($rt->base_price_quarterly ?? 0), 0, ',', '.') }}" autocomplete="off">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Tarif 6 Bulanan (Rp)</label>
                            <input type="text" inputmode="numeric" name="base_price_semiannual" class="form-control form-control-sm js-rt-rupiah" value="{{ number_format((float) ($rt->base_price_semiannual ?? 0), 0, ',', '.') }}" autocomplete="off">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Tarif Harian (Rp)</label>
                            <input type="text" inputmode="numeric" name="base_price_daily" class="form-control form-control-sm js-rt-rupiah" value="{{ number_format((float) $rt->base_price_daily, 0, ',', '.') }}" autocomplete="off">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Tarif Tahunan (Rp)</label>
                            <input type="text" inputmode="numeric" name="base_price_yearly" class="form-control form-control-sm js-rt-rupiah" value="{{ number_format((float) $rt->base_price_yearly, 0, ',', '.') }}" autocomplete="off">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Luas Kamar (m²)</label>
                            <input type="number" step="0.5" min="1" name="size_m2" class="form-control form-control-sm" value="{{ $rt->size_m2 }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Maks. Penghuni (Orang)</label>
                            <input type="number" min="1" max="20" name="max_occupants" class="form-control form-control-sm" value="{{ $rt->max_occupants ?? 1 }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Fasilitas Bawaan (pisahkan dengan koma)</label>
                            <input type="text" name="facilities_text" class="form-control form-control-sm" value="{{ is_array($rt->facilities) ? implode(', ', $rt->facilities) : '' }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Deskripsi Singkat</label>
                            <textarea name="description" class="form-control form-control-sm" rows="2">{{ $rt->description }}</textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top py-3 px-4">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary-teal rounded-3 px-3">
                        <i class="bi bi-check-lg me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    function formatDots(val) {
        const d = String(val || '').replace(/\D/g, '');
        if (!d) return '';
        return String(parseInt(d, 10)).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    document.querySelectorAll('.js-rt-rupiah').forEach(function (el) {
        el.addEventListener('input', function () {
            this.value = formatDots(this.value);
        });
    });
});
</script>
@endpush
