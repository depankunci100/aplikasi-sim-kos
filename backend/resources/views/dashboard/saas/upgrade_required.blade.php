@extends('layouts.app')

@section('title', 'Fitur Khusus Paket Pro')

@section('content')
<div class="sk-lock-card">
    <div class="sk-lock-header">
        <div class="sk-lock-icon">
            <i class="bi bi-lock-fill text-warning"></i>
        </div>
        <span class="sk-badge-pro mb-2">Khusus Paket Pro</span>
        <h3 class="fw-bold text-white mb-2">
            {{ $feature === 'accounting' ? 'Modul Akuntansi & Jurnal Terkunci' : 'Dashboard & Laporan Keuangan Terkunci' }}
        </h3>
        <p class="text-white-50 mb-0 mx-auto" style="max-width: 480px;">
            Akun Anda saat ini berada pada paket <strong class="text-white">{{ $usage['plan']->name }}</strong>.
            Paket Free hanya menyediakan ringkasan KPI pada Dashboard Utama dan maksimal {{ $usage['max_rooms'] ?? 5 }} kamar.
        </p>
    </div>

    <div class="p-4 p-sm-5">
        <h6 class="fw-bold text-uppercase small text-muted mb-3">Keuntungan Upgrade ke Paket {{ $proPlan->name }} (Rp {{ number_format($proPlan->price_monthly, 0, ',', '.') }}/bulan):</h6>
        <div class="row g-3 mb-4">
            <div class="col-sm-6">
                <div class="d-flex align-items-start gap-2 small">
                    <i class="bi bi-check-circle-fill text-success mt-1"></i>
                    <div><strong>Kamar & Properti Unlimited</strong> tanpa batas maksimal 5 kamar.</div>
                </div>
            </div>
            <div class="col-sm-6">
                <div class="d-flex align-items-start gap-2 small">
                    <i class="bi bi-check-circle-fill text-success mt-1"></i>
                    <div><strong>Dashboard Keuangan Lengkap</strong> dengan tren bulanan & analitik.</div>
                </div>
            </div>
            <div class="col-sm-6">
                <div class="d-flex align-items-start gap-2 small">
                    <i class="bi bi-check-circle-fill text-success mt-1"></i>
                    <div><strong>Laporan Finansial & CSV</strong> (Pendapatan, Arus Kas, Piutang, Laba Rugi).</div>
                </div>
            </div>
            <div class="col-sm-6">
                <div class="d-flex align-items-start gap-2 small">
                    <i class="bi bi-check-circle-fill text-success mt-1"></i>
                    <div><strong>Akuntansi Double-Entry</strong> (COA, Jurnal Umum, Neraca Saldo & Neraca).</div>
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 justify-content-center">
            <a href="{{ route('dashboard.subscription.index') }}" class="btn btn-primary-teal px-4 py-2 rounded-3">
                <i class="bi bi-rocket-takeoff me-1"></i> Lihat Paket & Ajukan Upgrade Pro
            </a>
            <a href="{{ route('dashboard.index') }}" class="btn btn-outline-secondary px-4 py-2 rounded-3">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard Utama
            </a>
        </div>
    </div>
</div>
@endsection
