@extends('layouts.app')

@section('title', 'Konfigurasi Paket & Kuota SaaS — Master Admin')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <span class="sk-badge-master mb-1"><i class="bi bi-shield-fill-check"></i> Master Admin SaaS</span>
        <h3 class="fw-bold mb-1">Konfigurasi Paket & Kuota SaaS</h3>
        <p class="text-muted small mb-0">Atur batas kamar, batas properti, harga langganan, dan hak akses laporan keuangan untuk setiap paket.</p>
    </div>
</div>

<div class="row g-4">
    @foreach($plans as $plan)
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <span class="{{ $plan->isPro() ? 'sk-badge-pro' : 'sk-badge-free' }}">{{ strtoupper($plan->code) }}</span>
                    <h5 class="fw-bold mb-0">Paket {{ $plan->name }}</h5>
                </div>
                <span class="badge bg-body-secondary text-body">{{ $plan->active_subscribers_count }} Owner Aktif</span>
            </div>
            <form action="{{ route('dashboard.saas.plans.update', $plan) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="card-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Paket</label>
                        <input type="text" name="name" class="form-control" value="{{ $plan->name }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Deskripsi</label>
                        <textarea name="description" class="form-control" rows="2">{{ $plan->description }}</textarea>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Harga 1 Bulan (Rp)</label>
                            <input type="number" name="price_monthly" class="form-control" value="{{ (int) $plan->price_monthly }}" min="0" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Harga 6 Bulan (Rp)</label>
                            <input type="number" name="price_semiannual" class="form-control" value="{{ (int) ($plan->price_semiannual ?? 0) }}" min="0" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Harga 1 Tahun (Rp)</label>
                            <input type="number" name="price_yearly" class="form-control" value="{{ (int) $plan->price_yearly }}" min="0" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Maks. Kamar</label>
                            <input type="number" name="max_rooms" class="form-control" value="{{ $plan->max_rooms }}" min="1" placeholder="Kosong = Unlimited">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Maks. Properti</label>
                            <input type="number" name="max_properties" class="form-control" value="{{ $plan->max_properties }}" min="1" placeholder="Kosong = Unlimited">
                        </div>
                    </div>

                    <div class="border-top pt-3 d-grid gap-2">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="has_financial_reports" value="1" id="fin{{ $plan->id }}" {{ $plan->has_financial_reports ? 'checked' : '' }}>
                            <label class="form-check-label small fw-semibold" for="fin{{ $plan->id }}">Akses Dashboard Keuangan & Laporan Finansial</label>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="has_accounting" value="1" id="acc{{ $plan->id }}" {{ $plan->has_accounting ? 'checked' : '' }}>
                            <label class="form-check-label small fw-semibold" for="acc{{ $plan->id }}">Akses Modul Akuntansi (COA, Jurnal, Neraca)</label>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="has_export" value="1" id="exp{{ $plan->id }}" {{ $plan->has_export ? 'checked' : '' }}>
                            <label class="form-check-label small fw-semibold" for="exp{{ $plan->id }}">Akses Ekspor CSV / Excel</label>
                        </div>
                    </div>
                </div>
                <div class="card-footer text-end py-3">
                    <button type="submit" class="btn btn-sm btn-primary-teal px-4 rounded-3">
                        <i class="bi bi-check2 me-1"></i> Simpan Konfigurasi
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endforeach
</div>
@endsection
