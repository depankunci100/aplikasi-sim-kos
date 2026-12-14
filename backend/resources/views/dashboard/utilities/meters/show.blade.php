@extends('layouts.app')

@section('title', 'Detail & Riwayat Meter ' . $meter->meter_number)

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
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('dashboard.utilities.meters.index') }}" class="btn btn-outline-secondary btn-sm rounded-3">
            <i class="bi bi-arrow-left"></i>
        </a>
        <div>
            <h4 class="fw-bold mb-0 text-dark">Meter #{{ $meter->meter_number }}</h4>
            <span class="text-muted small">
                {{ $meter->property->name ?? '-' }} &bull;
                @if($meter->room)
                    Kamar {{ $meter->room->room_number }}
                @elseif($meter->isOperational())
                    Operasional Kos / Area Umum
                @else
                    Meter Bersama / Komunal
                @endif
            </span>
        </div>
    </div>
    @if(!auth()->user()->isTenant())
    <div class="d-flex flex-wrap gap-2">
        @if(!auth()->user()->isStaff())
        <button type="button" class="btn btn-outline-secondary btn-sm rounded-3 px-3" data-bs-toggle="modal" data-bs-target="#editMeterDetailModal">
            <i class="bi bi-pencil me-1"></i> Edit Konfigurasi
        </button>
        @endif
        <a href="{{ route('dashboard.utilities.readings.index') }}" class="btn btn-outline-primary btn-sm rounded-3 px-3">
            <i class="bi bi-list-ul me-1"></i> Semua Riwayat Pencatatan
        </a>
    </div>
    @endif
</div>

<div class="row g-4 mb-4">
    <!-- Card Info Meter -->
    <div class="col-lg-4">
        <div class="card p-4 h-100">
            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">Spesifikasi Meter</h6>
            <div class="mb-3">
                <span class="text-muted small d-block">Jenis Utilitas &amp; Skema</span>
                <div class="d-flex flex-wrap gap-1 mt-1">
                    @if($meter->utility_type->value === 'electricity')
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                            <i class="bi bi-lightning-charge-fill me-1"></i> Listrik ({{ $meter->unit }})
                        </span>
                        @if($meter->isPrepaid())
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                <i class="bi bi-ticket-perforated-fill me-1"></i> Token PLN (Prabayar)
                            </span>
                        @else
                            <span class="badge bg-light text-muted border">Pascabayar</span>
                        @endif
                    @else
                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">
                            <i class="bi bi-droplet-fill me-1"></i> Air ({{ $meter->unit }})
                        </span>
                    @endif
                </div>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-6">
                    <span class="text-muted small d-block">{{ $meter->isPrepaid() ? 'Sisa kWh Terkini' : 'Angka Terkini' }}</span>
                    <span class="fs-4 fw-bold text-teal">{{ number_format($meter->current_reading, 2) }}</span>
                    <span class="text-muted small">{{ $meter->unit }}</span>
                </div>
                <div class="col-6">
                    <span class="text-muted small d-block">{{ $meter->isPrepaid() ? 'Sisa kWh Awal' : 'Baseline Awal' }}</span>
                    <span class="fs-5 fw-semibold text-dark">{{ number_format($meter->initial_reading, 2) }}</span>
                    <span class="text-muted small">{{ $meter->unit }}</span>
                </div>
            </div>

            <ul class="list-unstyled small text-muted border-top pt-3 mb-0">
                <li class="d-flex justify-content-between py-1">
                    <span>Tipe Alokasi:</span>
                    <strong class="text-dark">{{ $meter->meter_type->label() }}</strong>
                </li>
                @if($meter->utility_type->value === 'electricity' && $meter->power_capacity)
                <li class="d-flex justify-content-between py-1">
                    <span>Daya Listrik:</span>
                    <strong class="text-dark">{{ $meter->power_capacity }}</strong>
                </li>
                @endif
                <li class="d-flex justify-content-between py-1">
                    <span>Kapasitas Max:</span>
                    <strong class="text-dark">{{ $meter->max_reading ? number_format($meter->max_reading, 2) . ' ' . $meter->unit : 'Standar' }}</strong>
                </li>
                <li class="d-flex justify-content-between py-1">
                    <span>Tgl Pemasangan:</span>
                    <strong class="text-dark">{{ $meter->installed_at ? $meter->installed_at->format('d/m/Y') : '-' }}</strong>
                </li>
                <li class="d-flex justify-content-between py-1">
                    <span>Status Operasional:</span>
                    @if($meter->is_active)
                        <span class="badge bg-success-subtle text-success">Aktif</span>
                    @else
                        <span class="badge bg-secondary-subtle text-secondary">Nonaktif</span>
                    @endif
                </li>
            </ul>

            @if($meter->notes)
            <div class="mt-3 p-2 bg-light rounded small text-muted">
                <i class="bi bi-info-circle me-1"></i> {{ $meter->notes }}
            </div>
            @endif

            <!-- Snapshot Tarif Berlaku -->
            <div class="mt-4 pt-3 border-top">
                <span class="text-muted small d-block">
                    Tarif {{ $meter->utility_type->value === 'electricity' ? $meter->billingSchemeLabel() : 'Air' }} Berlaku:
                </span>
                @if($effectiveTariff)
                    <div class="d-flex align-items-baseline gap-1 mt-1">
                        <span class="fs-5 fw-bold text-dark">Rp {{ number_format($effectiveTariff->rate_per_unit, 0, ',', '.') }}</span>
                        <span class="small text-muted">/ {{ $effectiveTariff->unit }}</span>
                    </div>
                    <div class="small text-muted">Mulai berlaku sejak {{ $effectiveTariff->effective_from->format('d/m/Y') }}</div>
                @else
                    <div class="alert alert-warning py-2 px-3 small mt-2 mb-0">
                        <i class="bi bi-exclamation-triangle me-1"></i> Belum ada tarif {{ $meter->isPrepaid() ? 'Prabayar (Token)' : 'Pascabayar' }} aktif untuk properti ini.
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Riwayat Khusus Meter Ini (Per ID Meter) -->
    <div class="col-lg-8">
        <div class="card overflow-hidden">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="fw-bold text-dark mb-0">Riwayat {{ $meter->isPrepaid() ? 'Pengisian Token PLN' : 'Pembacaan & Konsumsi' }} — Meter #{{ $meter->meter_number }}</h6>
                    <div class="small text-muted">Menampilkan khusus riwayat untuk nomor meter ini saja.</div>
                </div>
                <span class="badge bg-light text-dark border">{{ $meter->readings->count() }} Riwayat</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase text-muted">
                        <tr>
                            <th>Tgl Catat</th>
                            @if($meter->isPrepaid())
                                <th>Kode Token &amp; Penanggung</th>
                                <th class="text-end">kWh Masuk</th>
                                <th class="text-end">Sisa kWh</th>
                                <th class="text-end">Total Nominal</th>
                            @else
                                <th class="text-end">Sebelumnya</th>
                                <th class="text-end">Saat Ini</th>
                                <th class="text-end">Pemakaian</th>
                                <th class="text-end">Estimasi Biaya</th>
                            @endif
                            <th class="text-center">Status</th>
                            <th class="text-end">Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($meter->readings as $reading)
                        <tr>
                            <td>
                                <a href="{{ route('dashboard.utilities.readings.show', $reading->id) }}" class="fw-semibold text-teal text-decoration-none">
                                    {{ $reading->reading_date->format('d/m/Y') }}
                                </a>
                                @if($reading->period_start && $reading->period_end)
                                    <div class="small text-muted">{{ $reading->period_start->format('d/m') }} - {{ $reading->period_end->format('d/m/Y') }}</div>
                                @endif
                            </td>
                            @if($meter->isPrepaid())
                                <td>
                                    @if($reading->token_code)
                                        <code class="small">{{ $reading->token_code }}</code>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                    <div class="small text-muted" style="font-size: 0.72rem;">{{ $reading->tokenPayerLabel() }}</div>
                                </td>
                                <td class="text-end">
                                    @if((float) $reading->kwh_added > 0)
                                        <span class="badge bg-success-subtle text-success fw-semibold">+{{ number_format((float) $reading->kwh_added, 2) }} kWh</span>
                                    @else
                                        <span class="text-muted small">Cek Sisa</span>
                                    @endif
                                </td>
                                <td class="text-end fw-bold">{{ number_format((float) ($reading->remaining_kwh ?? $reading->current_meter), 2) }} kWh</td>
                                <td class="text-end fw-semibold">
                                    Rp {{ number_format((float) $reading->total_cost, 0, ',', '.') }}
                                </td>
                            @else
                                <td class="text-end text-muted small">{{ number_format($reading->previous_meter, 2) }}</td>
                                <td class="text-end fw-bold">{{ number_format($reading->current_meter, 2) }}</td>
                                <td class="text-end">
                                    <span class="badge bg-teal-subtle text-teal fw-semibold">
                                        {{ number_format($reading->usage, 2) }} {{ $meter->unit }}
                                    </span>
                                </td>
                                <td class="text-end fw-semibold">
                                    Rp {{ number_format($reading->total_cost, 0, ',', '.') }}
                                    <div class="small text-muted">@ Rp {{ number_format($reading->rate_per_unit, 0, ',', '.') }}</div>
                                </td>
                            @endif
                            <td class="text-center">
                                @if($reading->status->value === 'approved')
                                    <span class="badge bg-success-subtle text-success">Disetujui</span>
                                @elseif($reading->status->value === 'pending_review')
                                    <span class="badge bg-warning-subtle text-warning">Menunggu Review</span>
                                @elseif($reading->status->value === 'rejected')
                                    <span class="badge bg-danger-subtle text-danger" title="{{ $reading->rejection_reason }}">Ditolak</span>
                                @else
                                    <span class="badge bg-light text-dark border">Draf</span>
                                @endif

                                @if($reading->is_billed)
                                    <div class="mt-1">
                                        <a href="{{ route('dashboard.invoices.show', $reading->invoice_id) }}" class="badge bg-primary-subtle text-primary border border-primary-subtle text-decoration-none">
                                            <i class="bi bi-receipt"></i> Billed
                                        </a>
                                    </div>
                                @endif
                            </td>
                            <td class="text-end">
                                <a href="{{ route('dashboard.utilities.readings.show', $reading->id) }}" class="btn btn-outline-secondary btn-sm rounded-3" title="Lihat Detail & Bukti">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-journal-x fs-2 text-secondary opacity-50 d-block mb-2"></i>
                                Belum ada riwayat pencatatan untuk meter #{{ $meter->meter_number }}.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Centered Modal: Edit Konfigurasi Meter -->
@if(!auth()->user()->isTenant() && !auth()->user()->isStaff())
<div class="modal fade" id="editMeterDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form action="{{ route('dashboard.utilities.meters.update', $meter->id) }}" method="POST" class="modal-content meter-modal-content border-0 shadow-lg rounded-4">
            @csrf
            @method('PUT')
            <div class="modal-header border-bottom py-3 px-4">
                <h5 class="modal-title fw-bold mb-0 d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3" style="width: 32px; height: 32px; background: rgba(23, 105, 210, 0.12); color: #1769D2;">
                        <i class="bi bi-pencil-square"></i>
                    </span>
                    <span>Edit Konfigurasi Meter</span>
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
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editDetailMeterActive" {{ $meter->is_active ? 'checked' : '' }}>
                            <label class="form-check-label small fw-semibold" for="editDetailMeterActive">Meter Aktif</label>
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
@endif
@endsection
