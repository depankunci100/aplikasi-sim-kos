@extends('layouts.app')

@section('title', 'Pencatatan & Review Meter Utilitas')

@push('styles')
<style>
    .util-modal-content {
        max-height: 88vh;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }
    .util-modal-content .modal-header,
    .util-modal-content .modal-footer {
        flex-shrink: 0;
    }
    .util-modal-content .modal-body {
        overflow-y: auto;
        flex: 1 1 auto;
        min-height: 0;
    }
</style>
@endpush

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1 text-dark">Pencatatan & Review Konsumsi Meter</h4>
        <p class="text-muted small mb-0">Catat meteran pascabayar (Listrik & Air), pengisian Token PLN prabayar, dan terbitkan tagihan.</p>
    </div>
    @if(!auth()->user()->isTenant())
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-warning text-dark fw-semibold btn-sm rounded-3 d-flex align-items-center gap-1" onclick="openCreateReadingModal('electricity_postpaid')">
            <i class="bi bi-lightning-charge-fill"></i> Listrik Pascabayar
        </button>
        <button type="button" class="btn btn-sm rounded-3 fw-semibold text-white d-flex align-items-center gap-1" style="background-color: #FF8500; border-color: #FF8500;" onclick="openCreateReadingModal('electricity_prepaid')">
            <i class="bi bi-ticket-perforated-fill"></i> Isi Token PLN
        </button>
        <button type="button" class="btn btn-primary-teal btn-sm rounded-3 d-flex align-items-center gap-1" onclick="openCreateReadingModal('water')">
            <i class="bi bi-droplet-fill"></i> Catat Air
        </button>
    </div>
    @endif
</div>

<!-- Review Status Tabs -->
<ul class="nav nav-pills mb-3 gap-2">
    <li class="nav-item">
        <a class="nav-link {{ empty($filters['status']) && !isset($filters['is_billed']) ? 'active bg-primary-teal text-white' : 'bg-white border text-dark' }}" href="{{ route('dashboard.utilities.readings.index') }}">
            Semua
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ ($filters['status'] ?? '') === 'pending_review' ? 'active bg-warning text-dark' : 'bg-white border text-dark' }}" href="{{ route('dashboard.utilities.readings.index', ['status' => 'pending_review']) }}">
            Menunggu Review
            @if($pendingCount > 0)
                <span class="badge bg-danger rounded-pill ms-1">{{ $pendingCount }}</span>
            @endif
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ ($filters['status'] ?? '') === 'approved' && !isset($filters['is_billed']) ? 'active bg-success text-white' : 'bg-white border text-dark' }}" href="{{ route('dashboard.utilities.readings.index', ['status' => 'approved']) }}">
            Disetujui
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ ($filters['status'] ?? '') === 'rejected' ? 'active bg-danger text-white' : 'bg-white border text-dark' }}" href="{{ route('dashboard.utilities.readings.index', ['status' => 'rejected']) }}">
            Ditolak
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ ($filters['is_billed'] ?? '') === '1' ? 'active bg-info text-white' : 'bg-white border text-dark' }}" href="{{ route('dashboard.utilities.readings.index', ['is_billed' => '1']) }}">
            Sudah Ditagihkan (Billed)
        </a>
    </li>
</ul>

<!-- Filter Bar -->
<div class="card p-3 mb-4">
    <form action="{{ route('dashboard.utilities.readings.index') }}" method="GET" class="row g-2 align-items-end">
        @if(!empty($filters['status']))
            <input type="hidden" name="status" value="{{ $filters['status'] }}">
        @endif
        @if(isset($filters['is_billed']))
            <input type="hidden" name="is_billed" value="{{ $filters['is_billed'] }}">
        @endif
        <div class="col-md-4">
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
        <div class="col-md-3">
            <label class="form-label small text-muted fw-semibold">Jenis Utilitas</label>
            <select name="utility_type" class="form-select form-select-sm">
                <option value="">Semua Jenis</option>
                <option value="electricity" {{ ($filters['utility_type'] ?? '') === 'electricity' ? 'selected' : '' }}>Listrik (Pascabayar & Token)</option>
                <option value="water" {{ ($filters['utility_type'] ?? '') === 'water' ? 'selected' : '' }}>Air (m³)</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small text-muted fw-semibold">ID Meter</label>
            <input type="number" name="meter_id" class="form-control form-control-sm" placeholder="Contoh: 1" value="{{ $filters['meter_id'] ?? '' }}">
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-primary-teal btn-sm w-100">
                <i class="bi bi-funnel"></i> Filter
            </button>
            <a href="{{ route('dashboard.utilities.readings.index') }}" class="btn btn-outline-secondary btn-sm" title="Reset">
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
                    <th>Tgl Catat</th>
                    <th>Properti & Penempatan</th>
                    <th>No. Meter</th>
                    <th>Jenis & Skema</th>
                    <th class="text-end">Meter / Sisa kWh</th>
                    <th class="text-end">Pemakaian / Isi</th>
                    <th class="text-end">Biaya / Nominal</th>
                    <th class="text-center">Bukti</th>
                    <th class="text-center">Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($readings as $reading)
                <tr>
                    <td>
                        <a href="{{ route('dashboard.utilities.readings.show', $reading->id) }}" class="fw-bold text-teal text-decoration-none">
                            {{ $reading->reading_date->format('d/m/Y') }}
                        </a>
                        <div class="small text-muted">Oleh: {{ $reading->recorder->name ?? '-' }}</div>
                    </td>
                    <td>
                        <div class="fw-semibold text-dark">{{ $reading->property->name ?? '-' }}</div>
                        <div class="small text-muted">
                            @if($reading->room)
                                Kamar {{ $reading->room->room_number }}
                                @if($reading->booking && $reading->booking->user)
                                    &bull; {{ $reading->booking->user->name }}
                                @endif
                            @elseif($reading->meter && $reading->meter->isOperational())
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Operasional Kos</span>
                            @else
                                <span class="badge bg-light text-dark border">Komunal / Bersama</span>
                            @endif
                        </div>
                    </td>
                    <td>
                        <code>{{ $reading->meter->meter_number ?? '-' }}</code>
                        @if($reading->is_prepaid_token && $reading->token_code)
                            <div class="small text-muted mt-1" style="font-size: 0.72rem;" title="Kode Token PLN">
                                <i class="bi bi-key me-1"></i>{{ $reading->token_code }}
                            </div>
                        @endif
                    </td>
                    <td>
                        @if($reading->is_prepaid_token)
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                <i class="bi bi-ticket-perforated-fill me-1"></i>Token PLN
                            </span>
                            <div class="mt-1">
                                @if($reading->token_payer === 'owner_operational')
                                    <span class="badge bg-secondary-subtle text-secondary" style="font-size: 0.68rem;">Operasional Kos</span>
                                @elseif($reading->token_payer === 'tenant_self')
                                    <span class="badge bg-info-subtle text-info-emphasis" style="font-size: 0.68rem;">Mandiri Penyewa</span>
                                @else
                                    <span class="badge bg-primary-subtle text-primary" style="font-size: 0.68rem;">Tagih Penyewa</span>
                                @endif
                            </div>
                        @elseif($reading->utility_type->value === 'electricity')
                            <span class="badge bg-warning-subtle text-warning-emphasis">Listrik</span>
                            <div class="small text-muted" style="font-size: 0.7rem;">Pascabayar</div>
                        @else
                            <span class="badge bg-info-subtle text-info-emphasis">Air</span>
                        @endif
                    </td>
                    <td class="text-end small">
                        @if($reading->is_prepaid_token)
                            <span class="text-muted">Sisa:</span>
                            <strong class="text-dark">{{ number_format((float) ($reading->remaining_kwh ?? $reading->current_meter), 2) }} kWh</strong>
                        @else
                            <span class="text-muted">{{ number_format($reading->previous_meter, 2) }}</span>
                            &rarr;
                            <strong class="text-dark">{{ number_format($reading->current_meter, 2) }}</strong>
                        @endif
                    </td>
                    <td class="text-end">
                        @if($reading->is_prepaid_token)
                            @if((float) $reading->kwh_added > 0)
                                <span class="badge bg-success-subtle text-success fw-semibold">+{{ number_format((float) $reading->kwh_added, 2) }} kWh</span>
                            @else
                                <span class="text-muted small">Cek Sisa</span>
                            @endif
                        @else
                            <span class="badge bg-teal-subtle text-teal fw-semibold">
                                {{ number_format($reading->usage, 2) }} {{ $reading->meter->unit ?? '' }}
                            </span>
                        @endif
                    </td>
                    <td class="text-end fw-semibold">
                        Rp {{ number_format($reading->total_cost, 0, ',', '.') }}
                        @if($reading->is_prepaid_token)
                            @if((float) $reading->admin_fee > 0)
                                <div class="small text-muted" style="font-size: 0.72rem;">Admin Rp {{ number_format((float) $reading->admin_fee, 0, ',', '.') }}</div>
                            @endif
                        @else
                            <div class="small text-muted">@ Rp {{ number_format($reading->rate_per_unit, 0, ',', '.') }}</div>
                        @endif
                    </td>
                    <td class="text-center">
                        @if($reading->proof_photo)
                            <a href="{{ route('dashboard.utilities.readings.proof', $reading->id) }}" target="_blank" class="badge bg-light text-primary border" title="Lihat Foto Bukti">
                                <i class="bi bi-camera"></i> Foto
                            </a>
                        @else
                            <span class="text-muted small">-</span>
                        @endif
                    </td>
                    <td class="text-center">
                        @if($reading->status->value === 'approved')
                            <span class="badge bg-success-subtle text-success">Disetujui</span>
                        @elseif($reading->status->value === 'pending_review')
                            <span class="badge bg-warning-subtle text-warning">Review</span>
                        @elseif($reading->status->value === 'rejected')
                            <span class="badge bg-danger-subtle text-danger" title="{{ $reading->rejection_reason }}">Ditolak</span>
                        @else
                            <span class="badge bg-light text-dark border">Draf</span>
                        @endif

                        @if($reading->is_billed)
                            <div class="mt-1">
                                <a href="{{ route('dashboard.invoices.show', $reading->invoice_id) }}" class="badge bg-primary text-white text-decoration-none">
                                    <i class="bi bi-receipt"></i> Billed
                                </a>
                            </div>
                        @elseif($reading->expense_id)
                            <div class="mt-1">
                                <a href="{{ route('dashboard.expenses.show', $reading->expense_id) }}" class="badge bg-success text-white text-decoration-none" title="Otomatis masuk Pengeluaran & Laporan Keuangan">
                                    <i class="bi bi-cash-stack"></i> Masuk Keuangan
                                </a>
                            </div>
                        @endif
                    </td>
                    <td class="text-end">
                        <div class="d-inline-flex gap-1">
                            @if(!$reading->is_billed && auth()->user()->hasRole('master_admin', 'super_admin', 'owner', 'manager', 'receptionist'))
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-3" data-bs-toggle="modal" data-bs-target="#editReadingModal{{ $reading->id }}" title="Edit / Koreksi">
                                    <i class="bi bi-pencil"></i> Edit
                                </button>
                            @endif
                            <a href="{{ route('dashboard.utilities.readings.show', $reading->id) }}" class="btn btn-sm btn-outline-secondary rounded-3" title="Detail & Tindakan">
                                <i class="bi bi-eye"></i> Detail
                            </a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="10" class="text-center py-5 text-muted">
                        <i class="bi bi-journal-x fs-2 text-secondary opacity-50 d-block mb-2"></i>
                        Tidak ada data pencatatan meter atau token yang sesuai filter.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($readings->hasPages())
    <div class="card-footer bg-white py-3">
        {{ $readings->links() }}
    </div>
    @endif
</div>

@if(!auth()->user()->isTenant())
<!-- Modal Tambah Pencatatan Meter (Listrik Pascabayar / Token PLN / Air) -->
<div class="modal fade" id="createReadingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form action="{{ route('dashboard.utilities.readings.store') }}" method="POST" enctype="multipart/form-data" class="modal-content util-modal-content border-0 shadow-lg rounded-4">
            @csrf
            <input type="hidden" name="is_prepaid_token" id="modalIsPrepaidInput" value="0">
            <div class="modal-header border-bottom py-3 px-4">
                <h5 class="modal-title fw-bold mb-0 d-flex align-items-center gap-2" id="createReadingModalTitle">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3" style="width: 32px; height: 32px; background: rgba(23, 105, 210, 0.12); color: #1769D2;">
                        <i class="bi bi-speedometer2"></i>
                    </span>
                    <span>Catat Utilitas (Listrik / Token PLN / Air)</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4 text-start">
                <!-- Pilih Mode: Listrik Pascabayar / Token PLN / Air -->
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Jenis Pencatatan <span class="text-danger">*</span></label>
                    <input type="hidden" name="utility_type" id="modalUtilityTypeHidden" value="electricity">
                    <div class="btn-group w-100" role="group">
                        <input type="radio" class="btn-check" name="_ui_mode" id="modeElecPostpaid" value="electricity_postpaid" checked onchange="syncModalMode()">
                        <label class="btn btn-outline-warning text-body fw-semibold btn-sm" for="modeElecPostpaid">
                            <i class="bi bi-lightning-charge-fill text-warning me-1"></i> Listrik Pascabayar
                        </label>

                        <input type="radio" class="btn-check" name="_ui_mode" id="modeElecPrepaid" value="electricity_prepaid" onchange="syncModalMode()">
                        <label class="btn btn-outline-danger fw-semibold btn-sm" for="modeElecPrepaid">
                            <i class="bi bi-ticket-perforated-fill me-1"></i> Token PLN (Prabayar)
                        </label>

                        <input type="radio" class="btn-check" name="_ui_mode" id="modeWater" value="water" onchange="syncModalMode()">
                        <label class="btn btn-outline-primary fw-semibold btn-sm" for="modeWater">
                            <i class="bi bi-droplet-fill text-info me-1"></i> Air (m³)
                        </label>
                    </div>
                </div>

                <div class="row g-3">
                    <!-- Pilih Meter Fisik -->
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Pilih Meter Fisik <span class="text-danger">*</span></label>
                        <select name="meter_id" id="modalMeterSelect" class="form-select form-select-sm" required onchange="onModalMeterChanged()">
                            <option value="">-- Pilih Meter Fisik --</option>
                            @foreach($meters as $meter)
                                @php
                                    $placement = $meter->room
                                        ? 'Kamar ' . $meter->room->room_number
                                        : ($meter->isOperational() ? 'Operasional Kos' : 'Komunal / Bersama');
                                    $schemeTag = $meter->utility_type->value === 'electricity'
                                        ? ($meter->isPrepaid() ? ' • Token PLN' : ' • Pascabayar')
                                        : '';
                                @endphp
                                <option value="{{ $meter->id }}"
                                        data-prop-id="{{ $meter->property_id }}"
                                        data-utype="{{ $meter->utility_type->value }}"
                                        data-scheme="{{ $meter->billing_scheme ?? 'postpaid' }}"
                                        data-mtype="{{ $meter->meter_type->value }}"
                                        data-unit="{{ $meter->unit ?: ($meter->utility_type->value === 'water' ? 'm³' : 'kWh') }}"
                                        data-current="{{ (float) $meter->current_reading }}"
                                        data-initial="{{ (float) $meter->initial_reading }}"
                                        data-prop="{{ $meter->property->name ?? '' }}"
                                        data-room="{{ $placement }}">
                                    {{ $meter->meter_number }} — {{ $meter->property->name ?? '' }} ({{ $placement }}{{ $schemeTag }})
                                </option>
                            @endforeach
                            <option value="__new__">+ Buat Meter Baru Otomatis (Belum Ada di Daftar)</option>
                        </select>
                        <div id="modalNoMeterHint" class="form-text text-info d-none">
                            <i class="bi bi-info-circle me-1"></i>Belum ada meter terdaftar untuk jenis ini. Silakan isi registrasi cepat di bawah agar meter otomatis dibuat sekaligus dicatat.
                        </div>
                    </div>

                    <!-- Form Buat Meter Baru Otomatis -->
                    <div class="col-12 d-none" id="modalNewMeterFields">
                        <div class="p-3 rounded-3 border" style="background-color: var(--sk-surface-subtle);">
                            <div class="fw-bold small mb-2 text-primary-teal">
                                <i class="bi bi-plus-circle me-1"></i>Registrasi Cepat Meter Baru
                            </div>
                            <input type="hidden" name="new_billing_scheme" id="modalNewBillingScheme" value="postpaid">
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold text-muted mb-1">Properti <span class="text-danger">*</span></label>
                                    <select name="new_property_id" id="modalNewPropSelect" class="form-select form-select-sm" onchange="syncModalNewRooms()">
                                        @foreach($propertiesWithRooms as $p)
                                            <option value="{{ $p->id }}" data-rooms='@json($p->rooms->map(fn($r) => ["id" => $r->id, "room_number" => $r->room_number])->values())'>
                                                {{ $p->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold text-muted mb-1">Peruntukan / Tipe Meter <span class="text-danger">*</span></label>
                                    <select name="new_meter_type" id="modalNewMeterType" class="form-select form-select-sm" onchange="onNewMeterTypeChanged()">
                                        <option value="individual">1 Listrik / Air per Kamar</option>
                                        <option value="shared">Bersama / Komunal (Seluruh Kos)</option>
                                        <option value="operational">Operasional Kos / Area Umum</option>
                                    </select>
                                </div>
                                <div class="col-md-6" id="modalNewRoomWrap">
                                    <label class="form-label small fw-semibold text-muted mb-1">Pilih Kamar</label>
                                    <select name="new_room_id" id="modalNewRoomSelect" class="form-select form-select-sm">
                                        <option value="">-- Pilih Kamar --</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold text-muted mb-1">No. Meter / ID Pelanggan PLN (Opsional)</label>
                                    <input type="text" name="new_meter_number" class="form-control form-control-sm" placeholder="Contoh: 14203948120 (kosongkan = otomatis)">
                                </div>
                                <div class="col-md-6" id="modalNewPowerWrap">
                                    <label class="form-label small fw-semibold text-muted mb-1">Daya Listrik (Opsional)</label>
                                    <input type="text" name="new_power_capacity" class="form-control form-control-sm" placeholder="Contoh: 900 VA, 1300 VA, 2200 VA">
                                </div>
                                <div class="col-md-6" id="modalNewInitialWrap">
                                    <label class="form-label small fw-semibold text-muted mb-1">Angka Awal / Baseline</label>
                                    <input type="number" step="0.01" min="0" name="new_initial_reading" id="modalNewInitialInput" class="form-control form-control-sm" value="0" oninput="updateModalUsagePreview()">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Info Meter Terpilih -->
                    <div class="col-12 d-none" id="modalMeterInfoBox">
                        <div class="p-3 rounded-3 border d-flex justify-content-between align-items-center" style="background-color: var(--sk-surface-subtle);">
                            <div>
                                <div class="small text-muted" id="modalInfoPropRoom">-</div>
                                <div class="fw-bold" id="modalInfoType">-</div>
                            </div>
                            <div class="text-end">
                                <div class="small text-muted" id="modalInfoPrevLabel">Pembacaan Sebelumnya:</div>
                                <span class="fw-bold fs-5 text-primary-teal" id="modalInfoPrev">0.00</span>
                                <span class="small text-muted" id="modalInfoUnit">kWh</span>
                            </div>
                        </div>
                    </div>

                    <!-- BLOK KHUSUS PASCABAYAR (Listrik Pascabayar & Air) -->
                    <div class="col-md-6" id="postpaidMeterWrap">
                        <label class="form-label small fw-semibold">Nilai Pembacaan Saat Ini <span class="text-danger">*</span></label>
                        <div class="input-group input-group-sm">
                            <input type="number" step="0.01" min="0" name="current_meter" id="modalCurrentMeterInput" class="form-control" placeholder="Contoh: 125.50" required oninput="updateModalUsagePreview()">
                            <span class="input-group-text" id="modalUnitBadge">kWh</span>
                        </div>
                        <div class="form-text small" id="modalUsageFeedback">Masukkan angka yang tertera pada display fisik meter.</div>
                    </div>

                    <!-- BLOK KHUSUS TOKEN PLN (PRABAYAR) -->
                    <div class="col-12 d-none" id="prepaidTokenFields">
                        <div class="p-3 rounded-3 border" style="background-color: var(--sk-surface-subtle);">
                            <div class="fw-bold small mb-3 text-danger">
                                <i class="bi bi-ticket-perforated-fill me-1"></i>Detail Pengisian / Pencatatan Token PLN
                            </div>
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Penanggung Biaya Token <span class="text-danger">*</span></label>
                                    <select name="token_payer" id="modalTokenPayer" class="form-select form-select-sm">
                                        <option value="tenant_billed">Dibeli Pengelola — Ditagihkan ke Penyewa (Bisa Buat Invoice)</option>
                                        <option value="owner_operational">Ditanggung Kos / Operasional (Area Umum / Listrik Include Sewa)</option>
                                        <option value="tenant_self">Diisi Mandiri Penyewa (Hanya Log & Monitoring Sisa kWh)</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Nominal Beli Token (Rp) <span class="text-danger">*</span></label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">Rp</span>
                                        <input type="text" inputmode="numeric" name="token_amount" id="modalTokenAmountInput" class="form-control money-dots" placeholder="Contoh: 100.000" oninput="formatMoneyDots(this); updateTokenTotalPreview();">
                                    </div>
                                    <div class="form-text small">Isi 0 jika hanya mencatat cek sisa kWh (Check-In/Out).</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Biaya Admin (Rp, Opsional)</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">Rp</span>
                                        <input type="text" inputmode="numeric" name="admin_fee" id="modalAdminFeeInput" class="form-control money-dots" placeholder="Contoh: 3.000" value="0" oninput="formatMoneyDots(this); updateTokenTotalPreview();">
                                    </div>
                                    <div class="form-text small fw-semibold text-primary-teal" id="modalTokenTotalPreview">Total: Rp 0</div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Jumlah kWh Masuk (Otomatis)</label>
                                    <div class="input-group input-group-sm">
                                        <input type="number" step="0.01" min="0" name="kwh_added" id="modalKwhAddedInput" class="form-control" placeholder="Contoh: 68.50">
                                        <span class="input-group-text">kWh</span>
                                    </div>
                                    <div class="form-text small" id="modalKwhAutoHint">Otomatis dihitung dari Master Tarif Listrik.</div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Sisa kWh di Meteran</label>
                                    <div class="input-group input-group-sm">
                                        <input type="number" step="0.01" min="0" name="remaining_kwh" class="form-control" placeholder="Contoh: 75.20">
                                        <span class="input-group-text">kWh</span>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Kode Token (20 Digit)</label>
                                    <input type="text" name="token_code" class="form-control form-control-sm" placeholder="1234-5678-9012-3456-7890">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tanggal Pencatatan <span class="text-danger">*</span></label>
                        <input type="date" name="reading_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                    </div>

                    <div class="col-md-6 postpaid-only-period">
                        <label class="form-label small fw-semibold">Periode Awal (Opsional)</label>
                        <input type="date" name="period_start" class="form-control form-control-sm">
                    </div>

                    <div class="col-md-6 postpaid-only-period">
                        <label class="form-label small fw-semibold">Periode Akhir (Opsional)</label>
                        <input type="date" name="period_end" class="form-control form-control-sm">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Foto Bukti Meter / Struk Token (Opsional)</label>
                        <input type="file" name="proof_photo" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Status Awal</label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="pending_review">Menunggu Review (Direkomendasikan)</option>
                            @if(in_array(auth()->user()->role->value, ['master_admin', 'super_admin', 'owner', 'manager']))
                                <option value="approved" selected>Langsung Disetujui</option>
                            @endif
                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label small fw-semibold">Catatan</label>
                        <textarea name="notes" rows="2" class="form-control form-control-sm" placeholder="Contoh: Pengisian token listrik area koridor / sisa kWh saat check-in kamar"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top py-3 px-4 bg-body-tertiary">
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-primary-teal rounded-3 px-4" id="modalCreateReadingSubmit">
                    <i class="bi bi-check-lg me-1"></i> Simpan Pencatatan
                </button>
            </div>
        </form>
    </div>
</div>
@endif

<!-- Modals Edit / Koreksi Pembacaan Meter & Token -->
@foreach($readings as $reading)
    @if(!$reading->is_billed && auth()->user()->hasRole('master_admin', 'super_admin', 'owner', 'manager', 'receptionist'))
    <div class="modal fade" id="editReadingModal{{ $reading->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form action="{{ route('dashboard.utilities.readings.correct', $reading->id) }}" method="POST" class="modal-content util-modal-content border-0 shadow-lg rounded-4">
                @csrf
                <div class="modal-header border-bottom py-3 px-4">
                    <div>
                        <div class="small text-muted">
                            {{ $reading->meter->meter_number ?? '-' }} &bull;
                            {{ $reading->is_prepaid_token ? 'Token PLN (Prabayar)' : ($reading->utility_type->value === 'water' ? 'Air (m³)' : 'Listrik Pascabayar') }}
                        </div>
                        <h5 class="modal-title fw-bold mb-0">
                            <i class="bi bi-pencil-square text-primary-teal me-2"></i>Edit / Koreksi {{ $reading->is_prepaid_token ? 'Token PLN' : 'Nilai Meter' }}
                        </h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4 text-start">
                    @if($reading->is_prepaid_token)
                        <div class="row g-3 mb-3">
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Penanggung Biaya</label>
                                <select name="token_payer" class="form-select form-select-sm">
                                    <option value="tenant_billed" {{ $reading->token_payer === 'tenant_billed' ? 'selected' : '' }}>Dibeli Pengelola (Tagih Penyewa)</option>
                                    <option value="owner_operational" {{ $reading->token_payer === 'owner_operational' ? 'selected' : '' }}>Ditanggung Kos / Operasional</option>
                                    <option value="tenant_self" {{ $reading->token_payer === 'tenant_self' ? 'selected' : '' }}>Diisi Mandiri Penyewa</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Nominal Token (Rp) <span class="text-danger">*</span></label>
                                <input type="text" inputmode="numeric" name="token_amount" class="form-control form-control-sm money-dots" value="{{ number_format((float) $reading->token_amount, 0, ',', '.') }}" oninput="formatMoneyDots(this)" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Biaya Admin (Rp)</label>
                                <input type="text" inputmode="numeric" name="admin_fee" class="form-control form-control-sm money-dots" value="{{ number_format((float) $reading->admin_fee, 0, ',', '.') }}" oninput="formatMoneyDots(this)">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">kWh Masuk</label>
                                <input type="number" step="0.01" min="0" name="kwh_added" class="form-control form-control-sm" value="{{ (float) $reading->kwh_added }}">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Sisa kWh</label>
                                <input type="number" step="0.01" min="0" name="remaining_kwh" class="form-control form-control-sm" value="{{ (float) ($reading->remaining_kwh ?? $reading->current_meter) }}">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Kode Token (20 Digit)</label>
                                <input type="text" name="token_code" class="form-control form-control-sm" value="{{ $reading->token_code }}">
                            </div>
                        </div>
                    @else
                        <div class="p-3 rounded-3 border mb-3" style="background-color: var(--sk-surface-subtle);">
                            <div class="small text-muted">{{ $reading->property->name ?? '-' }} • {{ $reading->room ? 'Kamar ' . $reading->room->room_number : 'Komunal' }}</div>
                            <div class="d-flex justify-content-between mt-2 small">
                                <span class="text-muted">Angka Sebelumnya:</span>
                                <strong>{{ number_format((float) $reading->previous_meter, 2) }} {{ $reading->meter->unit ?? '' }}</strong>
                            </div>
                            <div class="d-flex justify-content-between small">
                                <span class="text-muted">Angka Tercatat Saat Ini:</span>
                                <strong class="text-primary-teal">{{ number_format((float) $reading->current_meter, 2) }} {{ $reading->meter->unit ?? '' }}</strong>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nilai Pembacaan Baru <span class="text-danger">*</span></label>
                            <div class="input-group input-group-sm">
                                <input type="number" step="0.01" min="{{ (float) $reading->previous_meter }}" name="current_meter" class="form-control" value="{{ (float) $reading->current_meter }}" required>
                                <span class="input-group-text">{{ $reading->meter->unit ?? ($reading->utility_type->value === 'water' ? 'm³' : 'kWh') }}</span>
                            </div>
                            <div class="form-text small">Tidak boleh lebih kecil dari pembacaan sebelumnya ({{ number_format((float) $reading->previous_meter, 2) }}).</div>
                        </div>
                    @endif

                    <div class="mb-0">
                        <label class="form-label small fw-semibold">Alasan Perubahan / Koreksi <span class="text-danger">*</span></label>
                        <textarea name="reason" rows="2" class="form-control form-control-sm" required minlength="5" placeholder="Contoh: Salah ketik nominal atau angka meter sebelumnya."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top py-3 px-4 bg-body-tertiary">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary-teal rounded-3 px-4">
                        <i class="bi bi-check-lg me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif
@endforeach
@endsection

@push('scripts')
<script>
    const ELECTRICITY_TARIFF_RATES = @json($electricityTariffRates ?? []);

    function getActivePropertyIdForModal() {
        const meterSelect = document.getElementById('modalMeterSelect');
        if (!meterSelect) return null;
        if (meterSelect.value === '__new__') {
            const propSel = document.getElementById('modalNewPropSelect');
            return propSel ? propSel.value : null;
        }
        const opt = meterSelect.options[meterSelect.selectedIndex];
        return opt ? opt.getAttribute('data-prop-id') : null;
    }

    function formatMoneyDots(input) {
        const raw = (input.value || '').replace(/[^\d]/g, '');
        if (!raw) { input.value = ''; return; }
        input.value = raw.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function parseMoneyDots(val) {
        const raw = (val || '').replace(/[^\d]/g, '');
        return raw ? parseInt(raw, 10) : 0;
    }

    function updateTokenTotalPreview() {
        const amt = parseMoneyDots((document.getElementById('modalTokenAmountInput') || {}).value);
        const fee = parseMoneyDots((document.getElementById('modalAdminFeeInput') || {}).value);
        const total = amt + fee;
        const el = document.getElementById('modalTokenTotalPreview');
        if (el) {
            el.textContent = 'Total: Rp ' + total.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        // Hitung otomatis Jumlah kWh Masuk berdasarkan Master Tarif Listrik properti terpilih
        const kwhInput = document.getElementById('modalKwhAddedInput');
        const kwhHint = document.getElementById('modalKwhAutoHint');
        const propId = getActivePropertyIdForModal();
        const rate = propId ? parseFloat(ELECTRICITY_TARIFF_RATES[propId] || 0) : 0;

        if (rate > 0) {
            const rateFmt = Math.round(rate).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            if (amt > 0) {
                const estKwh = (amt / rate).toFixed(2);
                if (kwhInput) kwhInput.value = estKwh;
                if (kwhHint) {
                    kwhHint.className = 'form-text small text-success fw-semibold';
                    kwhHint.textContent = 'Otomatis: Rp ' + rateFmt + '/kWh (bisa diubah manual)';
                }
            } else {
                if (kwhInput) kwhInput.value = '';
                if (kwhHint) {
                    kwhHint.className = 'form-text small text-muted';
                    kwhHint.textContent = 'Tarif aktif: Rp ' + rateFmt + '/kWh';
                }
            }
        } else {
            if (kwhHint) {
                kwhHint.className = 'form-text small text-warning-emphasis';
                kwhHint.textContent = 'Tarif listrik belum diatur di Master Tarif Utilitas — isi kWh manual.';
            }
        }
    }

    function openCreateReadingModal(mode) {
        const mPost = document.getElementById('modeElecPostpaid');
        const mPre = document.getElementById('modeElecPrepaid');
        const mWat = document.getElementById('modeWater');
        if (mode === 'water' && mWat) {
            mWat.checked = true;
        } else if (mode === 'electricity_prepaid' && mPre) {
            mPre.checked = true;
        } else if (mPost) {
            mPost.checked = true;
        }
        syncModalMode();
        const modalEl = document.getElementById('createReadingModal');
        if (modalEl) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    }

    function getSelectedMode() {
        if ((document.getElementById('modeWater') || {}).checked) return 'water';
        if ((document.getElementById('modeElecPrepaid') || {}).checked) return 'electricity_prepaid';
        return 'electricity_postpaid';
    }

    function syncModalMode() {
        const mode = getSelectedMode();
        const isWater = mode === 'water';
        const isPrepaid = mode === 'electricity_prepaid';
        const uType = isWater ? 'water' : 'electricity';
        const unit = isWater ? 'm³' : 'kWh';

        const uHidden = document.getElementById('modalUtilityTypeHidden');
        const prepaidHidden = document.getElementById('modalIsPrepaidInput');
        const newSchemeHidden = document.getElementById('modalNewBillingScheme');
        const unitBadge = document.getElementById('modalUnitBadge');
        const meterSelect = document.getElementById('modalMeterSelect');
        const noMeterHint = document.getElementById('modalNoMeterHint');

        if (uHidden) uHidden.value = uType;
        if (prepaidHidden) prepaidHidden.value = isPrepaid ? '1' : '0';
        if (newSchemeHidden) newSchemeHidden.value = isPrepaid ? 'prepaid' : 'postpaid';
        if (unitBadge) unitBadge.textContent = unit;

        // Toggle postpaid vs prepaid fields
        const postpaidWrap = document.getElementById('postpaidMeterWrap');
        const prepaidWrap = document.getElementById('prepaidTokenFields');
        const curInput = document.getElementById('modalCurrentMeterInput');
        const tokenInput = document.getElementById('modalTokenAmountInput');
        const powerWrap = document.getElementById('modalNewPowerWrap');
        const initWrap = document.getElementById('modalNewInitialWrap');

        if (isPrepaid) {
            if (postpaidWrap) postpaidWrap.classList.add('d-none');
            if (prepaidWrap) prepaidWrap.classList.remove('d-none');
            if (curInput) curInput.removeAttribute('required');
            if (tokenInput) tokenInput.setAttribute('required', 'required');
            if (powerWrap) powerWrap.classList.remove('d-none');
            if (initWrap) initWrap.classList.add('d-none');
            document.querySelectorAll('.postpaid-only-period').forEach(el => el.classList.add('d-none'));
        } else {
            if (postpaidWrap) postpaidWrap.classList.remove('d-none');
            if (prepaidWrap) prepaidWrap.classList.add('d-none');
            if (curInput) curInput.setAttribute('required', 'required');
            if (tokenInput) tokenInput.removeAttribute('required');
            if (powerWrap) powerWrap.classList.toggle('d-none', isWater);
            if (initWrap) initWrap.classList.remove('d-none');
            document.querySelectorAll('.postpaid-only-period').forEach(el => el.classList.remove('d-none'));
        }

        if (!meterSelect) return;

        let visibleMeters = 0;
        let firstVisibleVal = '';
        Array.from(meterSelect.options).forEach(function (opt) {
            const ut = opt.getAttribute('data-utype');
            if (!ut) return;
            const sc = opt.getAttribute('data-scheme') || 'postpaid';
            const matches = isWater
                ? (ut === 'water')
                : (ut === 'electricity' && sc === (isPrepaid ? 'prepaid' : 'postpaid'));
            opt.hidden = !matches;
            opt.disabled = !matches;
            if (matches) {
                visibleMeters++;
                if (!firstVisibleVal) firstVisibleVal = opt.value;
            }
        });

        if (visibleMeters === 0) {
            meterSelect.value = '__new__';
            if (noMeterHint) noMeterHint.classList.remove('d-none');
        } else {
            meterSelect.value = firstVisibleVal;
            if (noMeterHint) noMeterHint.classList.add('d-none');
        }

        onModalMeterChanged();
    }

    function onNewMeterTypeChanged() {
        const mType = (document.getElementById('modalNewMeterType') || {}).value || 'individual';
        const roomWrap = document.getElementById('modalNewRoomWrap');
        const payerSel = document.getElementById('modalTokenPayer');
        if (roomWrap) {
            roomWrap.classList.toggle('d-none', mType !== 'individual');
        }
        if (payerSel && mType === 'operational') {
            payerSel.value = 'owner_operational';
        }
    }

    function syncModalNewRooms() {
        const propSelect = document.getElementById('modalNewPropSelect');
        const roomSelect = document.getElementById('modalNewRoomSelect');
        if (!propSelect || !roomSelect) return;

        roomSelect.innerHTML = '<option value="">-- Pilih Kamar --</option>';
        const opt = propSelect.options[propSelect.selectedIndex];
        if (!opt || !opt.dataset.rooms) return;
        try {
            const rooms = JSON.parse(opt.dataset.rooms);
            rooms.forEach(function (r) {
                const o = document.createElement('option');
                o.value = r.id;
                o.textContent = 'Kamar ' + r.room_number;
                roomSelect.appendChild(o);
            });
        } catch (e) {}
        updateTokenTotalPreview();
    }

    function onModalMeterChanged() {
        const meterSelect = document.getElementById('modalMeterSelect');
        const newFields = document.getElementById('modalNewMeterFields');
        const infoBox = document.getElementById('modalMeterInfoBox');
        const propSelect = document.getElementById('modalNewPropSelect');
        const payerSel = document.getElementById('modalTokenPayer');
        if (!meterSelect) return;

        const mode = getSelectedMode();
        const isPrepaid = mode === 'electricity_prepaid';
        const val = meterSelect.value;

        if (val === '__new__') {
            if (newFields) newFields.classList.remove('d-none');
            if (infoBox) infoBox.classList.add('d-none');
            if (propSelect) propSelect.setAttribute('required', 'required');
            syncModalNewRooms();
            onNewMeterTypeChanged();
        } else {
            if (newFields) newFields.classList.add('d-none');
            if (propSelect) propSelect.removeAttribute('required');

            const opt = meterSelect.options[meterSelect.selectedIndex];
            if (opt && opt.value && infoBox) {
                const prev = parseFloat(opt.getAttribute('data-current') || opt.getAttribute('data-initial') || '0');
                const unit = opt.getAttribute('data-unit') || (mode === 'water' ? 'm³' : 'kWh');
                const mType = opt.getAttribute('data-mtype') || 'individual';
                document.getElementById('modalInfoPropRoom').textContent = (opt.getAttribute('data-prop') || '') + ' • ' + (opt.getAttribute('data-room') || '');
                document.getElementById('modalInfoType').textContent = isPrepaid
                    ? 'Meter Listrik Token PLN (Prabayar)'
                    : (mode === 'water' ? 'Meter Air (m³)' : 'Meter Listrik Pascabayar (kWh)');
                document.getElementById('modalInfoPrevLabel').textContent = isPrepaid ? 'Sisa kWh Terakhir:' : 'Pembacaan Sebelumnya:';
                document.getElementById('modalInfoPrev').textContent = prev.toFixed(2);
                document.getElementById('modalInfoUnit').textContent = unit;
                document.getElementById('modalUnitBadge').textContent = unit;
                infoBox.classList.remove('d-none');

                if (isPrepaid && payerSel && mType === 'operational') {
                    payerSel.value = 'owner_operational';
                }
            } else if (infoBox) {
                infoBox.classList.add('d-none');
            }
        }
        updateModalUsagePreview();
        updateTokenTotalPreview();
    }

    function updateModalUsagePreview() {
        const mode = getSelectedMode();
        const submitBtn = document.getElementById('modalCreateReadingSubmit');
        if (mode === 'electricity_prepaid') {
            if (submitBtn) submitBtn.disabled = false;
            return;
        }

        const meterSelect = document.getElementById('modalMeterSelect');
        const curInput = document.getElementById('modalCurrentMeterInput');
        const fb = document.getElementById('modalUsageFeedback');
        if (!meterSelect || !curInput || !fb) return;

        let prev = 0;
        let unit = mode === 'water' ? 'm³' : 'kWh';
        if (meterSelect.value === '__new__') {
            prev = parseFloat((document.getElementById('modalNewInitialInput') || {}).value || '0') || 0;
        } else {
            const opt = meterSelect.options[meterSelect.selectedIndex];
            if (opt && opt.value) {
                prev = parseFloat(opt.getAttribute('data-current') || opt.getAttribute('data-initial') || '0') || 0;
                unit = opt.getAttribute('data-unit') || unit;
            }
        }

        if (curInput.value === '') {
            fb.className = 'form-text small';
            fb.textContent = 'Masukkan angka yang tertera pada display fisik meter.';
            if (submitBtn) submitBtn.disabled = false;
            return;
        }

        const cur = parseFloat(curInput.value);
        if (isNaN(cur) || cur < prev) {
            fb.className = 'form-text small text-danger fw-semibold';
            fb.textContent = 'Nilai saat ini (' + cur + ') tidak boleh lebih kecil dari pembacaan sebelumnya (' + prev.toFixed(2) + ').';
            if (submitBtn) submitBtn.disabled = true;
        } else {
            const diff = cur - prev;
            fb.className = 'form-text small text-success fw-semibold';
            fb.textContent = 'Estimasi pemakaian: +' + diff.toFixed(2) + ' ' + unit;
            if (submitBtn) submitBtn.disabled = false;
        }
    }
</script>
@endpush
