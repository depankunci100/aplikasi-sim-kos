@extends('layouts.app')

@section('title', 'Daftar Meter Utilitas')

@push('styles')
<style>
    .meter-modal-content {
        max-height: 88vh;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }
    .meter-modal-content .modal-header,
    .meter-modal-content .modal-footer {
        flex-shrink: 0;
    }
    .meter-modal-content .modal-body {
        overflow-y: auto;
        flex: 1 1 auto;
        min-height: 0;
    }
</style>
@endpush

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1 text-dark">Master Meter Utilitas</h4>
        <p class="text-muted small mb-0">Kelola meteran fisik listrik (kWh) dan air (m³) per kamar atau komunal.</p>
    </div>
    @if(!auth()->user()->isTenant())
    <div class="d-flex gap-2">
        <a href="{{ route('dashboard.utilities.readings.index') }}" class="btn btn-outline-teal btn-sm rounded-3 d-flex align-items-center gap-1 border-teal text-teal">
            <i class="bi bi-pencil-square"></i> Catat / Isi Token
        </a>
        <button type="button" class="btn btn-primary-teal btn-sm rounded-3 d-flex align-items-center gap-1 px-3" data-bs-toggle="modal" data-bs-target="#createMeterModal">
            <i class="bi bi-plus-circle"></i> Tambah Meter Baru
        </button>
    </div>
    @endif
</div>

<!-- Filter Box -->
<div class="card p-3 mb-4">
    <form action="{{ route('dashboard.utilities.meters.index') }}" method="GET" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small text-muted fw-semibold">Properti</label>
            <select name="property_id" class="form-select form-select-sm">
                <option value="">Semua Properti</option>
                @foreach($properties as $prop)
                    <option value="{{ $prop->id }}" {{ ($filters['property_id'] ?? '') == $prop->id ? 'selected' : '' }}>
                        {{ $prop->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted fw-semibold">Jenis Utilitas</label>
            <select name="utility_type" class="form-select form-select-sm">
                <option value="">Semua Jenis</option>
                <option value="electricity" {{ ($filters['utility_type'] ?? '') === 'electricity' ? 'selected' : '' }}>Listrik (kWh)</option>
                <option value="water" {{ ($filters['utility_type'] ?? '') === 'water' ? 'selected' : '' }}>Air (m³)</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted fw-semibold">Tipe Meter</label>
            <select name="meter_type" class="form-select form-select-sm">
                <option value="">Semua Tipe</option>
                <option value="individual" {{ ($filters['meter_type'] ?? '') === 'individual' ? 'selected' : '' }}>Individual (1 Kamar)</option>
                <option value="shared" {{ ($filters['meter_type'] ?? '') === 'shared' ? 'selected' : '' }}>Bersama (Komunal)</option>
                <option value="operational" {{ ($filters['meter_type'] ?? '') === 'operational' ? 'selected' : '' }}>Operasional Kos</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted fw-semibold">Skema Bayar</label>
            <select name="billing_scheme" class="form-select form-select-sm">
                <option value="">Semua Skema</option>
                <option value="postpaid" {{ ($filters['billing_scheme'] ?? '') === 'postpaid' ? 'selected' : '' }}>Pascabayar</option>
                <option value="prepaid" {{ ($filters['billing_scheme'] ?? '') === 'prepaid' ? 'selected' : '' }}>Token PLN (Prabayar)</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small text-muted fw-semibold">Pencarian</label>
            <input type="text" name="search" class="form-control form-control-sm" placeholder="No. Meter / Kamar..." value="{{ $filters['search'] ?? '' }}">
        </div>
        <div class="col-md-1 d-flex gap-1">
            <button type="submit" class="btn btn-primary-teal btn-sm w-100" title="Filter">
                <i class="bi bi-funnel"></i>
            </button>
            <a href="{{ route('dashboard.utilities.meters.index') }}" class="btn btn-outline-secondary btn-sm" title="Reset">
                <i class="bi bi-arrow-clockwise"></i>
            </a>
        </div>
    </form>
</div>

<!-- Table Card -->
<div class="card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase text-muted">
                <tr>
                    <th>No. Meter</th>
                    <th>Properti</th>
                    <th>Kamar / Penempatan</th>
                    <th>Jenis Utilitas</th>
                    <th>Tipe</th>
                    <th class="text-end">Pembacaan Terakhir</th>
                    <th class="text-center">Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($meters as $meter)
                <tr>
                    <td>
                        <a href="{{ route('dashboard.utilities.meters.show', $meter->id) }}" class="fw-bold text-teal text-decoration-none">
                            {{ $meter->meter_number }}
                        </a>
                        <div class="small text-muted">Awal: {{ number_format($meter->initial_reading, 2) }} {{ $meter->unit }}</div>
                    </td>
                    <td>
                        <span class="fw-semibold text-dark">{{ $meter->property->name ?? '-' }}</span>
                    </td>
                    <td>
                        @if($meter->room)
                            <span class="badge bg-light text-dark border">Kamar {{ $meter->room->room_number }}</span>
                        @elseif($meter->isOperational())
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Operasional Kos</span>
                        @else
                            <span class="badge bg-secondary-subtle text-secondary">Fasilitas Bersama</span>
                        @endif
                    </td>
                    <td>
                        @if($meter->utility_type->value === 'electricity')
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                <i class="bi bi-lightning-charge-fill me-1"></i> Listrik
                            </span>
                            @if($meter->isPrepaid())
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle ms-1">Token PLN</span>
                            @else
                                <span class="badge bg-light text-muted border ms-1">Pascabayar</span>
                            @endif
                            @if($meter->power_capacity)
                                <div class="small text-muted mt-1">{{ $meter->power_capacity }}</div>
                            @endif
                        @else
                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">
                                <i class="bi bi-droplet-fill me-1"></i> Air (m³)
                            </span>
                        @endif
                    </td>
                    <td>
                        <span class="small text-muted">{{ $meter->meter_type->label() }}</span>
                    </td>
                    <td class="text-end">
                        <span class="fw-bold fs-6 text-dark">{{ number_format($meter->current_reading, 2) }}</span>
                        <span class="small text-muted">{{ $meter->unit }}</span>
                        @if($meter->isPrepaid())
                            <div class="small text-muted" style="font-size: 0.72rem;">Sisa kWh</div>
                        @endif
                    </td>
                    <td class="text-center">
                        @if($meter->is_active)
                            <span class="badge bg-success-subtle text-success">Aktif</span>
                        @else
                            <span class="badge bg-secondary-subtle text-secondary">Nonaktif</span>
                        @endif
                    </td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <a href="{{ route('dashboard.utilities.meters.show', $meter->id) }}" class="btn btn-outline-teal" title="Riwayat Meter Ini">
                                <i class="bi bi-clock-history"></i> Riwayat
                            </a>
                            @if(!auth()->user()->isTenant() && !auth()->user()->isStaff())
                            <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editMeterModal{{ $meter->id }}" title="Edit Meter">
                                <i class="bi bi-pencil"></i>
                            </button>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center py-5 text-muted">
                        <i class="bi bi-speedometer2 fs-1 text-secondary opacity-50 d-block mb-2"></i>
                        Belum ada data meter utilitas yang sesuai dengan kriteria pencarian.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($meters->hasPages())
    <div class="card-footer bg-white py-3">
        {{ $meters->links() }}
    </div>
    @endif
</div>

<!-- Centered Modal: Tambah Meter Utilitas Baru -->
@if(!auth()->user()->isTenant())
<div class="modal fade" id="createMeterModal" tabindex="-1" aria-labelledby="createMeterModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form action="{{ route('dashboard.utilities.meters.store') }}" method="POST" class="modal-content meter-modal-content border-0 shadow-lg rounded-4">
            @csrf
            <div class="modal-header border-bottom py-3 px-4">
                <h5 class="modal-title fw-bold mb-0 d-flex align-items-center gap-2" id="createMeterModalLabel">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3" style="width: 32px; height: 32px; background: rgba(23, 105, 210, 0.12); color: #1769D2;">
                        <i class="bi bi-speedometer2"></i>
                    </span>
                    <span>Tambah Meter Utilitas Baru</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4 text-start">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Properti <span class="text-danger">*</span></label>
                        <select name="property_id" id="modalMeterPropertySelect" class="form-select form-select-sm @error('property_id') is-invalid @enderror" required>
                            <option value="">-- Pilih Properti --</option>
                            @foreach($properties as $property)
                                <option value="{{ $property->id }}" {{ old('property_id') == $property->id ? 'selected' : '' }}>
                                    {{ $property->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('property_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Tipe / Peruntukan Meter <span class="text-danger">*</span></label>
                        <select name="meter_type" id="modalMeterTypeSelect" class="form-select form-select-sm @error('meter_type') is-invalid @enderror" required>
                            <option value="individual" {{ old('meter_type', 'individual') === 'individual' ? 'selected' : '' }}>Individual (1 Kamar)</option>
                            <option value="shared" {{ old('meter_type') === 'shared' ? 'selected' : '' }}>Bersama (Komunal)</option>
                            <option value="operational" {{ old('meter_type') === 'operational' ? 'selected' : '' }}>Operasional Kos / Area Umum</option>
                        </select>
                        @error('meter_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12" id="modalMeterRoomWrap">
                        <label class="form-label fw-semibold small">Kamar (Opsional)</label>
                        <select name="room_id" id="modalMeterRoomSelect" class="form-select form-select-sm @error('room_id') is-invalid @enderror">
                            <option value="">-- Kosongkan untuk Meter Komunal / Operasional --</option>
                            @foreach($properties as $property)
                                @foreach($property->rooms as $room)
                                    <option value="{{ $room->id }}" data-property="{{ $property->id }}" {{ old('room_id') == $room->id ? 'selected' : '' }}>
                                        {{ $property->name }} - Kamar {{ $room->room_number }}
                                    </option>
                                @endforeach
                            @endforeach
                        </select>
                        @error('room_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Jenis Utilitas <span class="text-danger">*</span></label>
                        <select name="utility_type" id="modalMeterUtilitySelect" class="form-select form-select-sm @error('utility_type') is-invalid @enderror" required>
                            <option value="electricity" {{ old('utility_type', 'electricity') === 'electricity' ? 'selected' : '' }}>Listrik (kWh)</option>
                            <option value="water" {{ old('utility_type') === 'water' ? 'selected' : '' }}>Air (m³)</option>
                        </select>
                        @error('utility_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Satuan Pembacaan <span class="text-danger">*</span></label>
                        <input type="text" name="unit" id="modalMeterUnitInput" class="form-control form-control-sm @error('unit') is-invalid @enderror" value="{{ old('unit', 'kWh') }}" required>
                        @error('unit') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12" id="modalMeterSchemeWrap">
                        <label class="form-label fw-semibold small">Skema Listrik PLN <span class="text-danger">*</span></label>
                        <div class="btn-group w-100" role="group">
                            <input type="radio" class="btn-check" name="billing_scheme" id="meterSchemePostpaid" value="postpaid" {{ old('billing_scheme', 'postpaid') === 'postpaid' ? 'checked' : '' }}>
                            <label class="btn btn-outline-primary btn-sm fw-semibold" for="meterSchemePostpaid">
                                <i class="bi bi-speedometer2 me-1"></i> Pascabayar (Muncul di Pencatatan Meter PLN)
                            </label>

                            <input type="radio" class="btn-check" name="billing_scheme" id="meterSchemePrepaid" value="prepaid" {{ old('billing_scheme') === 'prepaid' ? 'checked' : '' }}>
                            <label class="btn btn-outline-danger btn-sm fw-semibold" for="meterSchemePrepaid">
                                <i class="bi bi-ticket-perforated-fill me-1"></i> Prabayar (Muncul di Menu Token PLN)
                            </label>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Nomor / Seri Fisik Meter <span class="text-danger">*</span></label>
                        <input type="text" name="meter_number" class="form-control form-control-sm @error('meter_number') is-invalid @enderror" placeholder="Contoh: 14203948120 atau PLN-01" value="{{ old('meter_number') }}" required>
                        @error('meter_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Daya Listrik (Opsional)</label>
                        <input type="text" name="power_capacity" class="form-control form-control-sm @error('power_capacity') is-invalid @enderror" placeholder="Contoh: 900 VA, 1300 VA, 2200 VA" value="{{ old('power_capacity') }}">
                        @error('power_capacity') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Angka / Sisa kWh Awal <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="initial_reading" class="form-control form-control-sm @error('initial_reading') is-invalid @enderror" value="{{ old('initial_reading', '0.00') }}" required>
                        @error('initial_reading') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Kapasitas Maks</label>
                        <input type="number" step="0.01" name="max_reading" class="form-control form-control-sm @error('max_reading') is-invalid @enderror" placeholder="Opsional" value="{{ old('max_reading') }}">
                        @error('max_reading') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold small">Tanggal Pasang</label>
                        <input type="date" name="installed_at" class="form-control form-control-sm @error('installed_at') is-invalid @enderror" value="{{ old('installed_at', date('Y-m-d')) }}">
                        @error('installed_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top py-3 px-4 bg-body-tertiary">
                <button type="button" class="btn btn-outline-secondary btn-sm rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary-teal btn-sm rounded-3 px-4">
                    <i class="bi bi-check-lg me-1"></i> Simpan Meter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Centered Modals: Edit Meter -->
@foreach($meters as $meter)
<div class="modal fade" id="editMeterModal{{ $meter->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form action="{{ route('dashboard.utilities.meters.update', $meter->id) }}" method="POST" class="modal-content meter-modal-content border-0 shadow-lg rounded-4">
            @csrf
            @method('PUT')
            <div class="modal-header border-bottom py-3 px-4">
                <h5 class="modal-title fw-bold mb-0 d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3" style="width: 32px; height: 32px; background: rgba(23, 105, 210, 0.12); color: #1769D2;">
                        <i class="bi bi-pencil-square"></i>
                    </span>
                    <span>Edit Meter: {{ $meter->meter_number }}</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4 text-start">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Nomor / Seri Meter <span class="text-danger">*</span></label>
                        <input type="text" name="meter_number" class="form-control form-control-sm" value="{{ $meter->meter_number }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Satuan <span class="text-danger">*</span></label>
                        <input type="text" name="unit" class="form-control form-control-sm" value="{{ $meter->unit }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Tipe / Peruntukan</label>
                        <select name="meter_type" class="form-select form-select-sm">
                            <option value="individual" {{ $meter->meter_type->value === 'individual' ? 'selected' : '' }}>Individual (1 Kamar)</option>
                            <option value="shared" {{ $meter->meter_type->value === 'shared' ? 'selected' : '' }}>Bersama (Komunal)</option>
                            <option value="operational" {{ $meter->meter_type->value === 'operational' ? 'selected' : '' }}>Operasional Kos / Area Umum</option>
                        </select>
                    </div>
                    @if($meter->utility_type->value === 'electricity')
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Skema Listrik PLN</label>
                        <select name="billing_scheme" class="form-select form-select-sm">
                            <option value="postpaid" {{ ($meter->billing_scheme ?? 'postpaid') === 'postpaid' ? 'selected' : '' }}>Pascabayar (Meter PLN)</option>
                            <option value="prepaid" {{ ($meter->billing_scheme ?? 'postpaid') === 'prepaid' ? 'selected' : '' }}>Prabayar (Token PLN)</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold small">Daya Listrik (VA)</label>
                        <input type="text" name="power_capacity" class="form-control form-control-sm" value="{{ $meter->power_capacity }}" placeholder="Contoh: 1300 VA">
                    </div>
                    @endif
                    <div class="col-md-6 d-flex align-items-end">
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editMeterActive{{ $meter->id }}" {{ $meter->is_active ? 'checked' : '' }}>
                            <label class="form-check-label small fw-semibold" for="editMeterActive{{ $meter->id }}">Meter Aktif</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold small">Catatan</label>
                        <textarea name="notes" rows="2" class="form-control form-control-sm">{{ $meter->notes }}</textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top py-3 px-4 bg-body-tertiary">
                <button type="button" class="btn btn-outline-secondary btn-sm rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary-teal btn-sm rounded-3 px-4">
                    <i class="bi bi-check-lg me-1"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endforeach
@endif

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const propSelect = document.getElementById('modalMeterPropertySelect');
        const roomSelect = document.getElementById('modalMeterRoomSelect');
        const utilSelect = document.getElementById('modalMeterUtilitySelect');
        const unitInput = document.getElementById('modalMeterUnitInput');
        const schemeWrap = document.getElementById('modalMeterSchemeWrap');
        const typeSelect = document.getElementById('modalMeterTypeSelect');
        const roomWrap = document.getElementById('modalMeterRoomWrap');

        if (propSelect && roomSelect) {
            function filterRooms() {
                const selectedPropId = propSelect.value;
                Array.from(roomSelect.options).forEach(opt => {
                    if (!opt.value) return;
                    opt.style.display = (!selectedPropId || opt.dataset.property === selectedPropId) ? '' : 'none';
                });
            }
            propSelect.addEventListener('change', filterRooms);
            filterRooms();
        }

        if (utilSelect && unitInput) {
            function syncUtil() {
                const isElec = utilSelect.value === 'electricity';
                unitInput.value = isElec ? 'kWh' : 'm3';
                if (schemeWrap) schemeWrap.classList.toggle('d-none', !isElec);
            }
            utilSelect.addEventListener('change', syncUtil);
            syncUtil();
        }

        if (typeSelect && roomWrap) {
            function syncRoomVis() {
                roomWrap.classList.toggle('d-none', typeSelect.value !== 'individual');
            }
            typeSelect.addEventListener('change', syncRoomVis);
            syncRoomVis();
        }
    });
</script>
@endpush
@endsection
