<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — SewaHunian</title>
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
            background: radial-gradient(circle at 15% 20%, rgba(23, 105, 210, 0.14), transparent 42%),
                        radial-gradient(circle at 85% 80%, rgba(255, 133, 0, 0.14), transparent 42%),
                        var(--sk-bg);
            padding: 1.5rem;
        }
        .sk-auth-card {
            max-width: 960px;
            width: 100%;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: var(--sk-shadow-lg);
            border: 1px solid var(--sk-border);
            background-color: var(--sk-surface);
        }
        .sk-auth-aside {
            background: linear-gradient(145deg, #102B5C 0%, #1769D2 100%);
            color: #ffffff;
            padding: 2.75rem 2.25rem;
        }
    </style>
</head>
<body>
<div class="sk-auth-wrap">
    <div class="sk-auth-card">
        <div class="row g-0">
            <!-- Left Visual Panel -->
            <div class="col-lg-5 sk-auth-aside d-none d-lg-flex flex-column justify-content-between">
                <div>
                    <a href="{{ route('public.catalog') }}" class="d-inline-flex align-items-center gap-2 text-white text-decoration-none mb-4">
                        <img src="{{ asset('images/ruangkita-icon-dark.svg') }}" alt="SewaHunian" width="44" height="44" style="object-fit: contain;">
                        <div class="lh-1">
                            <span class="fw-bold fs-4">Sewa<span style="color: #FF8500;">Hunian</span></span>
                            <div class="text-white-50" style="font-size: 0.72rem;">Temukan Hunian Terbaik untukmu</div>
                        </div>
                    </a>
                    <h2 class="fw-bold text-white mb-3">Satu Aplikasi, Banyak Pilihan Hunian</h2>
                    <p class="text-white-50 mb-4">
                        Mulai gratis hingga 5 kamar, kelola booking, tagihan otomatis, dan tayangkan properti Anda di Marketplace terverifikasi.
                    </p>
                    <ul class="list-unstyled d-grid gap-2 small text-white-75">
                        <li><i class="bi bi-check-circle-fill text-info me-2"></i> Paket Free hingga 5 kamar aktif</li>
                        <li><i class="bi bi-check-circle-fill text-info me-2"></i> Paket Pro: Unlimited kamar & laporan akuntansi</li>
                        <li><i class="bi bi-check-circle-fill text-info me-2"></i> Marketplace terkurasi dengan izin Master Admin</li>
                    </ul>
                </div>
                <div class="pt-4 border-top border-white border-opacity-10 small text-white-50">
                    &copy; {{ date('Y') }} SewaHunian — Temukan Hunian Terbaik untukmu
                </div>
            </div>

            <!-- Right Form Panel -->
            <div class="col-lg-7 p-4 p-sm-5">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h4 class="fw-bold mb-1">Masuk ke Portal</h4>
                        <p class="text-muted small mb-0">Masuk sebagai Master Admin, Owner, Staf, atau Penyewa</p>
                    </div>
                    <a href="{{ route('public.catalog') }}" class="btn btn-sm btn-outline-secondary rounded-3">
                        <i class="bi bi-arrow-left me-1"></i> Katalog
                    </a>
                </div>

                @if($errors->any())
                    <div class="alert alert-danger py-2 small rounded-3" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        {{ $errors->first() }}
                    </div>
                @endif

                @if(session('success'))
                    <div class="alert alert-success py-2 small rounded-3" role="alert">
                        {{ session('success') }}
                    </div>
                @endif

                <form action="{{ route('login.post') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label for="email" class="form-label small fw-semibold">Email atau No. Handphone</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input type="text" name="email" id="email" class="form-control" value="{{ old('email', 'owner@simkos.id') }}" required autofocus placeholder="nama@simkos.id">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label small fw-semibold">Kata Sandi</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" name="password" id="password" class="form-control" value="Password123!" required placeholder="••••••••">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remember" id="remember" checked>
                            <label class="form-check-label small text-muted" for="remember">Ingat Saya</label>
                        </div>
                        <a href="{{ route('register') }}" class="small fw-semibold text-decoration-none text-primary-teal">
                            Daftar Owner Baru (Gratis) →
                        </a>
                    </div>

                    <button type="submit" class="btn btn-primary-teal w-100 py-2 rounded-3 mb-3">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Masuk ke Dashboard
                    </button>
                </form>

                <hr class="my-3">

                <!-- Quick Demo Accounts -->
                <div class="small text-muted text-center mb-2 fw-semibold">Akun Demo Pengujian Cepat:</div>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <button type="button" class="btn btn-warning text-dark fw-semibold btn-sm rounded-3" onclick="setDemo('admin@simkos.id')">
                        <i class="bi bi-shield-check me-1"></i> Master Admin
                    </button>
                    <button type="button" class="btn btn-outline-teal btn-sm rounded-3" onclick="setDemo('owner@simkos.id')">
                        Owner (Pro)
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-3" onclick="setDemo('owner.free@simkos.id')">
                        Owner (Free)
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-3" onclick="setDemo('manager@simkos.id')">
                        Manager
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-3" onclick="setDemo('resepsionis@simkos.id')">
                        Kasir
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-3" onclick="setDemo('staff@simkos.id')">
                        Staff
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function setDemo(email) {
        document.getElementById('email').value = email;
        document.getElementById('password').value = 'Password123!';
    }
</script>
</body>
</html>
