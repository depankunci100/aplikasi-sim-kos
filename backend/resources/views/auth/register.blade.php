<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Pemilik Hunian (Gratis) — SewaHunian</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/simkos-tokens.css') }}">
    <style>
        .sk-auth-wrap {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: radial-gradient(circle at 12% 18%, rgba(23, 105, 210, 0.14), transparent 42%),
                        radial-gradient(circle at 88% 82%, rgba(255, 133, 0, 0.14), transparent 42%),
                        var(--sk-bg);
            padding: 1.5rem;
        }
        .sk-reg-card {
            max-width: 1040px;
            width: 100%;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: var(--sk-shadow-lg);
            border: 1px solid var(--sk-border);
            background-color: var(--sk-surface);
        }
        .sk-reg-aside {
            background: linear-gradient(155deg, #102B5C 0%, #1769D2 100%);
            color: #ffffff;
            padding: 2.5rem 2rem;
        }
    </style>
</head>
<body>
<div class="sk-auth-wrap">
    <div class="sk-reg-card">
        <div class="row g-0">
            <!-- Left Plan Highlights -->
            <div class="col-lg-4 sk-reg-aside d-flex flex-column justify-content-between">
                <div>
                    <a href="{{ route('public.catalog') }}" class="d-inline-flex align-items-center gap-2 text-white text-decoration-none mb-4">
                        <img src="{{ asset('images/ruangkita-icon-dark.svg') }}" alt="SewaHunian" width="42" height="42" style="object-fit: contain;">
                        <div class="lh-1">
                            <span class="fw-bold fs-4">Sewa<span style="color: #FF8500;">Hunian</span></span>
                            <div class="text-white-50" style="font-size: 0.72rem;">Temukan Hunian Terbaik untukmu</div>
                        </div>
                    </a>
                    <span class="badge bg-white bg-opacity-25 text-white mb-2">Paket Awal: {{ $freePlan->name }} (Rp 0)</span>
                    <h3 class="fw-bold text-white mb-3">Mulai Digitalisasi Kos Anda Hari Ini</h3>
                    <p class="text-white-50 small mb-4">
                        Daftar gratis tanpa kartu kredit. Kelola hingga {{ $freePlan->max_rooms ?? 5 }} kamar dan ajukan penayangan ke Marketplace kami setelah properti siap.
                    </p>
                    <div class="p-3 rounded-4 mb-3" style="background: rgba(255,255,255,0.10); border: 1px solid rgba(255,255,255,0.14);">
                        <div class="fw-bold small mb-2">Termasuk di Paket Free:</div>
                        <ul class="list-unstyled small mb-0 d-grid gap-1 text-white-75">
                            <li><i class="bi bi-check2-circle text-info me-1"></i> Maks. {{ $freePlan->max_rooms ?? 5 }} kamar & {{ $freePlan->max_properties ?? 1 }} properti</li>
                            <li><i class="bi bi-check2-circle text-info me-1"></i> Booking, invoice & verifikasi bayar</li>
                            <li><i class="bi bi-check2-circle text-info me-1"></i> KPI ringkas di Dashboard Utama</li>
                            <li><i class="bi bi-lock text-warning me-1"></i> Laporan Keuangan & Akuntansi di Paket Pro (Rp {{ number_format($proPlan->price_monthly, 0, ',', '.') }}/bln)</li>
                        </ul>
                    </div>
                </div>
                <div class="small text-white-50">
                    Sudah punya akun? <a href="{{ route('login') }}" class="text-white fw-semibold">Masuk di sini</a>
                </div>
            </div>

            <!-- Right Registration Form -->
            <div class="col-lg-8 p-4 p-sm-5">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h4 class="fw-bold mb-1">Registrasi Pemilik Properti (Owner)</h4>
                        <p class="text-muted small mb-0">Lengkapi data akun dan properti pertama Anda</p>
                    </div>
                    <a href="{{ route('public.catalog') }}" class="btn btn-sm btn-outline-secondary rounded-3">
                        <i class="bi bi-arrow-left me-1"></i> Katalog
                    </a>
                </div>

                @if($errors->any())
                    <div class="alert alert-danger py-2 small rounded-3">
                        <ul class="mb-0 ps-3">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('register.post') }}" method="POST">
                    @csrf
                    <div class="fw-bold small text-uppercase text-muted mb-2">1. Informasi Akun Pemilik</div>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nama Lengkap</label>
                            <input type="text" name="name" class="form-control" value="{{ old('name') }}" required placeholder="Contoh: Budi Santoso">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">No. WhatsApp / HP</label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" required placeholder="0812xxxxxxxx">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label small fw-semibold">Email</label>
                            <input type="email" name="email" class="form-control" value="{{ old('email') }}" required placeholder="owner@kosanda.com">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Kata Sandi</label>
                            <input type="password" name="password" class="form-control" required minlength="8" placeholder="Minimal 8 karakter">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Konfirmasi Kata Sandi</label>
                            <input type="password" name="password_confirmation" class="form-control" required minlength="8" placeholder="Ulangi kata sandi">
                        </div>
                    </div>

                    <div class="fw-bold small text-uppercase text-muted mb-2">2. Properti Pertama Anda</div>
                    <div class="row g-3 mb-4">
                        <div class="col-md-7">
                            <label class="form-label small fw-semibold">Nama Kos / Guesthouse</label>
                            <input type="text" name="property_name" class="form-control" value="{{ old('property_name') }}" required placeholder="Contoh: Kos Harmoni Putra">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Jenis Properti</label>
                            <select name="property_type" class="form-select" required>
                                <option value="kos" {{ old('property_type') === 'kos' ? 'selected' : '' }}>Kos-kosan</option>
                                <option value="guesthouse" {{ old('property_type') === 'guesthouse' ? 'selected' : '' }}>Guesthouse / Homestay</option>
                                <option value="hybrid" {{ old('property_type', 'hybrid') === 'hybrid' ? 'selected' : '' }}>Hybrid (Kos & Harian)</option>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Kota</label>
                            <input type="text" name="property_city" class="form-control" value="{{ old('property_city') }}" required placeholder="Contoh: Malang">
                        </div>
                        <div class="col-md-7">
                            <label class="form-label small fw-semibold">Alamat Lengkap</label>
                            <input type="text" name="property_address" class="form-control" value="{{ old('property_address') }}" required placeholder="Jl. Contoh No. 12">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary-teal w-100 py-2 rounded-3">
                        <i class="bi bi-rocket-takeoff me-1"></i> Buat Akun Gratis & Masuk Dashboard
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
</body>
</html>
