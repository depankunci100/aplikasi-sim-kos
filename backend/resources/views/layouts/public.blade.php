<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Temukan Hunian Terbaik untukmu') — SewaHunian</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

    <!-- Early Theme Sync -->
    <script>
        (function () {
            var theme = localStorage.getItem('simkos_theme') ||
                (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-bs-theme', theme);
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3.3 & Bootstrap Icons (Single Framework, Zero Conflict) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- SIM KOS Public Design System -->
    <link rel="stylesheet" href="{{ asset('css/simkos-tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('css/simkos-public.css') }}">

    @stack('styles')
</head>
<body class="sk-public">
    <!-- Sticky Modern Public Navbar -->
    <header class="navbar navbar-expand-lg sk-pub-navbar">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-decoration-none me-4" href="{{ route('public.catalog') }}">
                <img src="{{ asset('images/ruangkita-icon.svg') }}" alt="SewaHunian" width="40" height="40" class="flex-shrink-0" style="object-fit: contain;">
                <span class="lh-1">
                    <span class="d-block fw-bold" style="font-size: 1.15rem; letter-spacing: -0.02em;">
                        <span class="rk-wordmark-primary">Sewa</span><span class="rk-wordmark-accent">Hunian</span>
                    </span>
                    <small class="text-muted fw-normal" style="font-size: 0.7rem;">Temukan Hunian Terbaik untukmu</small>
                </span>
            </a>

            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav" aria-label="Buka Navigasi">
                <i class="bi bi-list fs-4"></i>
            </button>

            <div class="collapse navbar-collapse" id="publicNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 gap-lg-1">
                    <li class="nav-item">
                        <a class="nav-link fw-semibold px-3 rounded-3 {{ request()->routeIs('public.catalog', 'public.home') ? 'active text-primary-teal' : '' }}" href="{{ route('public.catalog') }}">
                            <i class="bi bi-grid me-1"></i> Katalog Kamar
                        </a>
                    </li>
                </ul>

                <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center gap-2 mt-2 mt-lg-0">
                    <!-- Quick Tracking Form -->
                    <form id="quickTrackForm" class="d-flex gap-1" onsubmit="event.preventDefault(); var t = this.token.value.trim(); if (t) window.location.href = '{{ url('/booking/track') }}/' + encodeURIComponent(t);">
                        <input type="text" name="token" class="form-control form-control-sm rounded-3" placeholder="Lacak token booking..." style="min-width: 185px;">
                        <button type="submit" class="btn btn-sm btn-outline-secondary rounded-3" title="Lacak Pemesanan">
                            <i class="bi bi-search"></i>
                        </button>
                    </form>

                    <!-- Theme Toggle -->
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" id="publicThemeToggleBtn" title="Ganti Mode Gelap/Terang" aria-label="Ganti Tema">
                        <i class="bi bi-moon-stars" id="publicThemeToggleIcon"></i>
                    </button>

                    @auth
                        <a href="{{ auth()->user()->isMasterAdmin() ? route('dashboard.saas.index') : route('dashboard.index') }}" class="btn btn-sm btn-teal rounded-3 px-3">
                            <i class="bi bi-speedometer2 me-1"></i> Dashboard
                        </a>
                    @else
                        <a href="{{ route('register') }}" class="btn btn-sm btn-outline-teal rounded-3 px-3">
                            <i class="bi bi-building-add me-1"></i> Daftarkan Kos
                        </a>
                        <a href="{{ route('login') }}" class="btn btn-sm btn-teal rounded-3 px-3">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="py-4 flex-grow-1">
        @if(session('success'))
            <div class="container mb-3">
                <div class="alert alert-success alert-dismissible fade show rounded-3 d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-check-circle-fill"></i>
                    <div>{{ session('success') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="container mb-3">
                <div class="alert alert-danger alert-dismissible fade show rounded-3 d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-exclamation-octagon-fill"></i>
                    <div>{{ session('error') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="sk-pub-footer">
        <div class="container">
            <div class="row align-items-center g-3">
                <div class="col-md-6 text-center text-md-start">
                    <div class="d-inline-flex align-items-center gap-2 mb-1">
                        <img src="{{ asset('images/ruangkita-icon.svg') }}" alt="SewaHunian" width="26" height="26" style="object-fit: contain;">
                        <span class="fw-bold"><span class="rk-wordmark-primary">Sewa</span><span class="rk-wordmark-accent">Hunian</span></span>
                    </div>
                    <div>Temukan Hunian Terbaik untukmu — Kos, Apartemen, & Guesthouse Terverifikasi.</div>
                </div>
                <div class="col-md-6 text-center text-md-end d-flex justify-content-center justify-content-md-end gap-3 flex-wrap">
                    <a href="{{ route('public.catalog') }}" class="text-decoration-none text-muted">Katalog Marketplace</a>
                    <a href="{{ route('register') }}" class="text-decoration-none text-muted">Daftar Owner (Gratis)</a>
                    <a href="{{ route('login') }}" class="text-decoration-none text-muted">Portal Login</a>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function () {
            function syncPublicThemeIcon(theme) {
                var icon = document.getElementById('publicThemeToggleIcon');
                if (!icon) return;
                icon.className = theme === 'dark' ? 'bi bi-sun-fill text-warning' : 'bi bi-moon-stars';
            }

            document.addEventListener('DOMContentLoaded', function () {
                var current = document.documentElement.getAttribute('data-bs-theme') || 'light';
                syncPublicThemeIcon(current);

                var btn = document.getElementById('publicThemeToggleBtn');
                if (btn) {
                    btn.addEventListener('click', function () {
                        var now = document.documentElement.getAttribute('data-bs-theme') || 'light';
                        var next = now === 'dark' ? 'light' : 'dark';
                        document.documentElement.setAttribute('data-bs-theme', next);
                        document.documentElement.setAttribute('data-theme', next);
                        localStorage.setItem('simkos_theme', next);
                        syncPublicThemeIcon(next);
                    });
                }
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>
