@extends('layouts.app')

@section('title', 'Langganan & Paket SaaS')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Paket Langganan SaaS</h3>
        <p class="text-muted small mb-0">Pantau penggunaan kuota kamar, properti, serta akses fitur Laporan Keuangan & Akuntansi Anda.</p>
    </div>
    <span class="{{ $usage['is_pro'] ? 'sk-badge-pro' : 'sk-badge-free' }} px-3 py-2" style="font-size: 0.78rem;">
        <i class="bi {{ $usage['is_pro'] ? 'bi-stars' : 'bi-box' }}"></i>
        Paket Aktif: {{ $usage['plan']->name }}
    </span>
</div>

<!-- Usage Summary Row -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card sk-stat-card h-100 p-3">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Kuota Kamar</div>
                    <h4 class="fw-bold my-1">
                        {{ $usage['rooms_count'] }}
                        <span class="fs-6 fw-normal text-muted">/ {{ $usage['max_rooms'] ?? 'Unlimited' }}</span>
                    </h4>
                </div>
                <span class="sk-stat-icon bg-teal-subtle"><i class="bi bi-door-open"></i></span>
            </div>
            @if($usage['max_rooms'] !== null)
                @php $pctRoom = min(100, round(($usage['rooms_count'] / max(1, $usage['max_rooms'])) * 100)); @endphp
                <div class="progress" style="height: 7px;">
                    <div class="progress-bar {{ $pctRoom >= 100 ? 'bg-danger' : 'bg-primary-teal' }}" style="width: {{ $pctRoom }}%"></div>
                </div>
                <small class="text-muted mt-1 d-block">
                    {{ $usage['rooms_remaining'] > 0 ? "Sisa {$usage['rooms_remaining']} slot kamar lagi." : 'Batas 5 kamar paket Free tercapai.' }}
                </small>
            @else
                <small class="text-success fw-semibold"><i class="bi bi-infinity me-1"></i> Tanpa batas jumlah kamar</small>
            @endif
        </div>
    </div>

    <div class="col-md-4">
        <div class="card sk-stat-card h-100 p-3">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Kuota Properti</div>
                    <h4 class="fw-bold my-1">
                        {{ $usage['properties_count'] }}
                        <span class="fs-6 fw-normal text-muted">/ {{ $usage['max_properties'] ?? 'Unlimited' }}</span>
                    </h4>
                </div>
                <span class="sk-stat-icon bg-primary-subtle text-primary"><i class="bi bi-buildings"></i></span>
            </div>
            @if($usage['max_properties'] !== null)
                @php $pctProp = min(100, round(($usage['properties_count'] / max(1, $usage['max_properties'])) * 100)); @endphp
                <div class="progress" style="height: 7px;">
                    <div class="progress-bar {{ $pctProp >= 100 ? 'bg-warning' : 'bg-primary' }}" style="width: {{ $pctProp }}%"></div>
                </div>
                <small class="text-muted mt-1 d-block">Paket Free mendukung maks. {{ $usage['max_properties'] }} properti.</small>
            @else
                <small class="text-success fw-semibold"><i class="bi bi-infinity me-1"></i> Multi-cabang tanpa batas</small>
            @endif
        </div>
    </div>

    <div class="col-md-4">
        <div class="card sk-stat-card h-100 p-3">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Laporan Keuangan & Akuntansi</div>
                    <h4 class="fw-bold my-1 {{ $usage['has_financial_reports'] ? 'text-success' : 'text-warning' }}">
                        {{ $usage['has_financial_reports'] ? 'Terbuka Penuh' : 'Terbatas (Free)' }}
                    </h4>
                </div>
                <span class="sk-stat-icon {{ $usage['has_financial_reports'] ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' }}">
                    <i class="bi {{ $usage['has_financial_reports'] ? 'bi-unlock-fill' : 'bi-lock-fill' }}"></i>
                </span>
            </div>
            <small class="text-muted">
                {{ $usage['has_financial_reports'] ? 'Semua laporan finansial, ekspor CSV & jurnal akuntansi aktif.' : 'Hanya KPI ringkas di Dashboard Utama. Upgrade ke Pro untuk akses penuh.' }}
            </small>
        </div>
    </div>
</div>

<!-- Plans Comparison -->
<div class="row g-4 mb-4">
    @foreach($plans as $plan)
        @php $isCurrent = $usage['plan']->id === $plan->id; @endphp
        <div class="col-lg-6">
            <div class="card h-100 {{ $plan->isPro() ? 'border-primary shadow-sm' : '' }}">
                <div class="card-body p-4 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <span class="{{ $plan->isPro() ? 'sk-badge-pro' : 'sk-badge-free' }} mb-2">{{ $plan->name }}</span>
                            <h4 class="fw-bold mb-1">
                                Rp {{ number_format($plan->price_monthly, 0, ',', '.') }}
                                <span class="fs-6 fw-normal text-muted">/bulan</span>
                            </h4>
                            @if($plan->price_yearly > 0)
                                <div class="small text-muted">atau Rp {{ number_format($plan->price_yearly, 0, ',', '.') }} / tahun (lebih hemat)</div>
                            @else
                                <div class="small text-muted">Gratis selamanya</div>
                            @endif
                        </div>
                        @if($isCurrent)
                            <span class="badge text-bg-success rounded-pill px-3 py-2">Paket Aktif</span>
                        @endif
                    </div>

                    <p class="text-muted small mb-3">{{ $plan->description }}</p>

                    <ul class="list-unstyled d-grid gap-2 small mb-4">
                        <li class="d-flex align-items-center gap-2">
                            <i class="bi bi-check-circle-fill text-success"></i>
                            <span>Kamar: <strong>{{ $plan->max_rooms ? "Maks. {$plan->max_rooms} kamar" : 'Unlimited kamar' }}</strong></span>
                        </li>
                        <li class="d-flex align-items-center gap-2">
                            <i class="bi bi-check-circle-fill text-success"></i>
                            <span>Properti: <strong>{{ $plan->max_properties ? "Maks. {$plan->max_properties} properti" : 'Unlimited properti' }}</strong></span>
                        </li>
                        <li class="d-flex align-items-center gap-2">
                            <i class="bi {{ $plan->has_financial_reports ? 'bi-check-circle-fill text-success' : 'bi-x-circle text-muted' }}"></i>
                            <span class="{{ !$plan->has_financial_reports ? 'text-muted' : '' }}">Dashboard Keuangan & Laporan Finansial (Pendapatan, Arus Kas, Piutang, Laba Rugi)</span>
                        </li>
                        <li class="d-flex align-items-center gap-2">
                            <i class="bi {{ $plan->has_accounting ? 'bi-check-circle-fill text-success' : 'bi-x-circle text-muted' }}"></i>
                            <span class="{{ !$plan->has_accounting ? 'text-muted' : '' }}">Modul Akuntansi Double-Entry (COA, Jurnal Umum, Neraca Saldo & Neraca)</span>
                        </li>
                        <li class="d-flex align-items-center gap-2">
                            <i class="bi {{ $plan->has_export ? 'bi-check-circle-fill text-success' : 'bi-x-circle text-muted' }}"></i>
                            <span class="{{ !$plan->has_export ? 'text-muted' : '' }}">Ekspor Laporan ke CSV / Excel</span>
                        </li>
                    </ul>

                    <div class="mt-auto">
                        @if($plan->isPro() && !$usage['is_pro'] && auth()->user()->isOwner())
                            @if($hasPendingRequest)
                                <button type="button" class="btn btn-warning w-100 rounded-3 fw-semibold" disabled>
                                    <i class="bi bi-hourglass-split me-1"></i> Pengajuan Upgrade Sedang Diproses Master Admin
                                </button>
                            @else
                                <button type="button" class="btn btn-primary-teal w-100 rounded-3 py-2" data-bs-toggle="modal" data-bs-target="#upgradeModal">
                                    <i class="bi bi-rocket-takeoff me-1"></i> Ajukan Upgrade ke {{ $plan->name }}
                                </button>
                            @endif
                        @elseif($isCurrent)
                            <button type="button" class="btn btn-outline-secondary w-100 rounded-3" disabled>Paket Anda Saat Ini</button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<!-- Upgrade Request History -->
@if($upgradeRequests->isNotEmpty())
<div class="card">
    <div class="card-header py-3">
        <h5 class="fw-bold mb-0"><i class="bi bi-clock-history me-2"></i>Riwayat Pengajuan Upgrade</h5>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Paket Diminta</th>
                    <th>Siklus</th>
                    <th>Nominal</th>
                    <th>Referensi Bayar</th>
                    <th>Status</th>
                    <th>Catatan Master Admin</th>
                </tr>
            </thead>
            <tbody>
                @foreach($upgradeRequests as $req)
                    <tr>
                        <td class="small">{{ $req->created_at->format('d M Y H:i') }}</td>
                        <td class="fw-semibold">{{ $req->requestedPlan?->name }}</td>
                        <td class="small text-capitalize">{{ $req->billing_cycle === 'yearly' ? 'Tahunan' : 'Bulanan' }}</td>
                        <td class="fw-semibold">Rp {{ number_format($req->amount, 0, ',', '.') }}</td>
                        <td class="small text-muted">{{ $req->payment_reference ?: '-' }}</td>
                        <td>
                            @if($req->status === 'approved')
                                <span class="badge text-bg-success">Disetujui</span>
                            @elseif($req->status === 'rejected')
                                <span class="badge text-bg-danger">Ditolak</span>
                            @else
                                <span class="badge text-bg-warning">Menunggu Persetujuan</span>
                            @endif
                        </td>
                        <td class="small text-muted">{{ $req->admin_notes ?: '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

<!-- Upgrade Modal -->
@php $proPlanModel = $plans->firstWhere('code', 'pro'); @endphp
@if($proPlanModel && !$usage['is_pro'] && auth()->user()->isOwner())
<div class="modal fade" id="upgradeModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-rocket-takeoff text-primary-teal me-2"></i>Ajukan Upgrade ke Paket Pro</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('dashboard.subscription.upgrade') }}" method="POST">
                @csrf
                <input type="hidden" name="requested_plan_id" value="{{ $proPlanModel->id }}">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Pilih Siklus Tagihan</label>
                        <select name="billing_cycle" class="form-select" required>
                            <option value="monthly">Bulanan — Rp {{ number_format($proPlanModel->price_monthly, 0, ',', '.') }} / bulan</option>
                            <option value="yearly">Tahunan — Rp {{ number_format($proPlanModel->price_yearly, 0, ',', '.') }} / tahun (Hemat 2 bulan)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Referensi / Bukti Transfer (Opsional)</label>
                        <input type="text" name="payment_reference" class="form-control" placeholder="Contoh: TRF-BCA-20261210-001">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Catatan untuk Master Admin</label>
                        <textarea name="payment_notes" class="form-control" rows="2" placeholder="Informasi tambahan pembayaran atau aktivasi..."></textarea>
                    </div>
                    <div class="alert alert-info py-2 small mb-0 rounded-3">
                        <i class="bi bi-info-circle me-1"></i> Setelah pengajuan disetujui oleh <strong>Master Admin SaaS</strong>, kuota kamar unlimited dan seluruh modul Laporan Keuangan & Akuntansi akan langsung aktif.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary-teal px-3">Kirim Pengajuan Upgrade</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
