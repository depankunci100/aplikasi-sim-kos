<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — SewaHunian</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}" />

    <!-- Early Theme Sync (Zero Flash) -->
    <script>
        (function () {
            var theme = localStorage.getItem('simkos_theme') ||
                (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-bs-theme', theme);
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>

    <!-- Fonts: Plus Jakarta Sans & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet" />

    <!-- Bootstrap 5.3.3 + Bootstrap Icons 1.11.3 (Single Framework, Zero Conflict) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />

    <!-- SIM KOS Unified Zero-Conflict Design System -->
    <link rel="stylesheet" href="{{ asset('css/simkos-tokens.css') }}" />
    <link rel="stylesheet" href="{{ asset('css/simkos-dashboard.css') }}" />

    @stack('styles')
</head>
<body class="sk-dashboard">
@php
    $authUser = auth()->user();
    $sidebarUsage = $authUser && !$authUser->isTenant()
        ? app(\App\Services\Saas\SubscriptionService::class)->getUsageForUser($authUser)
        : null;
    $hasFinanceAccess = $authUser ? $authUser->canAccessFinancialReports() : false;
    $pendingSaasUpgrades = $authUser && $authUser->isMasterAdmin()
        ? \App\Models\SubscriptionUpgradeRequest::where('status', \App\Models\SubscriptionUpgradeRequest::STATUS_PENDING)->count()
        : 0;
    $pendingMarketplaceCount = $authUser && $authUser->isMasterAdmin()
        ? \App\Models\Property::where('marketplace_status', \App\Models\Property::MARKETPLACE_PENDING)->count()
        : 0;
@endphp

<div class="sk-shell">
    <!-- Sidebar Backdrop (Mobile) -->
    <div class="sk-sidebar-backdrop" id="sidebarBackdrop"></div>

    <!-- Sidebar -->
    <aside id="sidebarMenu" class="sk-sidebar" aria-label="Navigasi Utama">
        <!-- Brand Header -->
        <div class="sk-sidebar-brand">
            <a class="d-flex align-items-center gap-2 text-decoration-none" href="{{ route('dashboard.index') }}">
                <img src="{{ asset('images/ruangkita-icon.svg') }}" alt="SewaHunian" width="38" height="38" class="flex-shrink-0" style="object-fit: contain;" />
                <div class="lh-1">
                    <div class="fw-bold" style="font-size: 1.15rem; letter-spacing: -0.02em;">
                        <span class="rk-wordmark-primary">Sewa</span><span class="rk-wordmark-accent">Hunian</span>
                    </div>
                    <small class="text-muted" style="font-size: 0.7rem;">Temukan Hunian Terbaik untukmu</small>
                </div>
            </a>
            <button type="button" class="btn btn-sm btn-link text-muted d-xl-none p-1" id="sidebarCloseBtn" aria-label="Tutup Menu">
                <i class="bi bi-x-lg fs-5"></i>
            </button>
        </div>

        <!-- Scrollable Navigation -->
        <nav class="sk-sidebar-nav">
            @if($authUser->isMasterAdmin())
            <!-- 0. MASTER ADMIN SAAS -->
            <div class="sk-nav-section">Master Admin SaaS</div>
            <a class="sk-nav-link sidebar-link {{ request()->routeIs('dashboard.saas.index') ? 'active' : '' }}" href="{{ route('dashboard.saas.index') }}">
                <i class="bi bi-cpu sk-nav-icon"></i>
                <span>Command Center SaaS</span>
            </a>
            <a class="sk-nav-link sidebar-link {{ request()->routeIs('dashboard.saas.marketplace*') ? 'active' : '' }}" href="{{ route('dashboard.saas.marketplace') }}">
                <i class="bi bi-shop-window sk-nav-icon"></i>
                <span>Izin Marketplace</span>
                @if($pendingMarketplaceCount > 0)
                    <span class="badge rounded-pill text-bg-warning ms-auto">{{ $pendingMarketplaceCount }}</span>
                @endif
            </a>
            <a class="sk-nav-link sidebar-link {{ request()->routeIs('dashboard.saas.upgrades*') ? 'active' : '' }}" href="{{ route('dashboard.saas.upgrades') }}">
                <i class="bi bi-rocket-takeoff sk-nav-icon"></i>
                <span>Pengajuan Upgrade</span>
                @if($pendingSaasUpgrades > 0)
                    <span class="badge rounded-pill text-bg-danger ms-auto">{{ $pendingSaasUpgrades }}</span>
                @endif
            </a>
            <a class="sk-nav-link sidebar-link {{ request()->routeIs('dashboard.saas.tenants*') ? 'active' : '' }}" href="{{ route('dashboard.saas.tenants') }}">
                <i class="bi bi-people sk-nav-icon"></i>
                <span>Kelola Owner SaaS</span>
            </a>
            <a class="sk-nav-link sidebar-link {{ request()->routeIs('dashboard.saas.plans*') ? 'active' : '' }}" href="{{ route('dashboard.saas.plans') }}">
                <i class="bi bi-sliders sk-nav-icon"></i>
                <span>Paket & Kuota SaaS</span>
            </a>
            @endif

            <!-- 1. BERANDA -->
            <div class="sk-nav-section">Menu Utama</div>
            <a class="sk-nav-link sidebar-link {{ request()->routeIs('dashboard.index') ? 'active' : '' }}" href="{{ route('dashboard.index') }}">
                <i class="bi bi-grid-1x2 sk-nav-icon"></i>
                <span>Dashboard Utama</span>
            </a>

            @if($authUser->canAccessMenu('subscription') && !$authUser->isMasterAdmin())
            <a class="sk-nav-link sidebar-link {{ request()->routeIs('dashboard.subscription.*') ? 'active' : '' }}" href="{{ route('dashboard.subscription.index') }}">
                <i class="bi bi-stars sk-nav-icon"></i>
                <span>Langganan SaaS</span>
                @if($sidebarUsage && $sidebarUsage['is_pro'])
                    <span class="sk-badge-pro ms-auto">PRO</span>
                @else
                    <span class="sk-badge-free ms-auto">FREE</span>
                @endif
            </a>
            @endif

            @if($authUser->isOwner() || $authUser->isMasterAdmin())
            <a class="sk-nav-link sidebar-link {{ request()->routeIs('dashboard.roles.*') ? 'active' : '' }}" href="{{ route('dashboard.roles.index') }}">
                <i class="bi bi-shield-lock sk-nav-icon"></i>
                <span>Pengaturan Role & Akses</span>
            </a>
            @endif

            <!-- 2. MASTER DATA -->
            @if($authUser->canAccessAnyMenu(['properties', 'buildings', 'room_types', 'rooms', 'assets', 'utility_meters', 'utility_tariffs', 'expense_categories']))
            @php
                $isMasterActive = request()->routeIs(
                    'dashboard.properties.*',
                    'dashboard.buildings.*',
                    'dashboard.room-types.*',
                    'dashboard.rooms.*',
                    'dashboard.assets.*',
                    'dashboard.utilities.meters.*',
                    'dashboard.utilities.tariffs.*',
                    'dashboard.expenses.categories'
                );
            @endphp
            <a class="sk-nav-link {{ $isMasterActive ? 'active' : '' }}" data-bs-toggle="collapse" href="#submenuMaster" role="button" aria-expanded="{{ $isMasterActive ? 'true' : 'false' }}" aria-controls="submenuMaster">
                <i class="bi bi-database sk-nav-icon"></i>
                <span>Master Data</span>
                <i class="bi bi-chevron-right sk-chevron"></i>
            </a>
            <div class="collapse {{ $isMasterActive ? 'show' : '' }}" id="submenuMaster">
                <ul class="sk-submenu">
                    @if($authUser->canAccessMenu('properties'))
                    <li>
                        <a class="sk-submenu-link sidebar-sublink {{ request()->routeIs('dashboard.properties.*') ? 'active' : '' }}" href="{{ route('dashboard.properties.index') }}">
                            Master Properti
                        </a>
                    </li>
                    @endif
                    @if($authUser->canAccessMenu('buildings'))
                    <li>
                        <a class="sk-submenu-link sidebar-sublink {{ request()->routeIs('dashboard.buildings.*') ? 'active' : '' }}" href="{{ route('dashboard.buildings.index') }}">
                            Master Gedung
                        </a>
                    </li>
                    @endif
                    @if($authUser->canAccessMenu('room_types'))
                    <li>
                        <a class="sk-submenu-link sidebar-sublink {{ request()->routeIs('dashboard.room-types.*') ? 'active' : '' }}" href="{{ route('dashboard.room-types.index') }}">
                            Master Tipe Kamar
                        </a>
                    </li>
                    @endif
                    @if($authUser->canAccessMenu('rooms'))
                    <li>
                        <a class="sk-submenu-link sidebar-sublink d-flex align-items-center justify-content-between {{ request()->routeIs('dashboard.rooms.*') ? 'active' : '' }}" href="{{ route('dashboard.rooms.index') }}">
                            <span>Master Kamar</span>
                            @if($sidebarUsage && $sidebarUsage['max_rooms'] !== null)
                                <span class="badge bg-body-secondary text-body">{{ $sidebarUsage['rooms_count'] }}/{{ $sidebarUsage['max_rooms'] }}</span>
                            @endif
                        </a>
                    </li>
                    @endif
                    @if($authUser->canAccessMenu('assets'))
                    <li>
                        <a class="sk-submenu-link sidebar-sublink {{ request()->routeIs('dashboard.assets.*') ? 'active' : '' }}" href="{{ route('dashboard.assets.index') }}">
                            Master Aset & Inventaris
                        </a>
                    </li>
                    @endif
                    @if($authUser->canAccessMenu('utility_meters'))
                    <li>
                        <a class="sk-submenu-link sidebar-sublink {{ request()->routeIs('dashboard.utilities.meters.*') ? 'active' : '' }}" href="{{ route('dashboard.utilities.meters.index') }}">
                            Master Meter Listrik/Air
                        </a>
                    </li>
                    @endif
                    @if($authUser->canAccessMenu('utility_tariffs'))
                    <li>
                        <a class="sk-submenu-link sidebar-sublink {{ request()->routeIs('dashboard.utilities.tariffs.*') ? 'active' : '' }}" href="{{ route('dashboard.utilities.tariffs.index') }}">
                            Pengaturan Tarif Utilitas
                        </a>
                    </li>
                    @endif
                    @if($authUser->canAccessMenu('expense_categories'))
                    <li>
                        <a class="sk-submenu-link sidebar-sublink {{ request()->routeIs('dashboard.expenses.categories') ? 'active' : '' }}" href="{{ route('dashboard.expenses.categories') }}">
                            Kategori Pengeluaran
                        </a>
                    </li>
                    @endif
                </ul>
            </div>
            @endif

            <!-- 3. OPERASIONAL SEWA -->
            @if($authUser->canAccessAnyMenu(['bookings', 'invoices', 'pelunasan', 'payments', 'deposits', 'settlements', 'announcements']))
            @php
                $isOperasionalSewaActive = request()->routeIs(
                    'dashboard.bookings.*',
                    'dashboard.invoices.*',
                    'dashboard.pelunasan.*',
                    'dashboard.payments.*',
                    'dashboard.deposits.*',
                    'dashboard.announcements.*'
                );
            @endphp
            <a class="sk-nav-link {{ $isOperasionalSewaActive ? 'active' : '' }}" data-bs-toggle="collapse" href="#submenuOperasionalSewa" role="button" aria-expanded="{{ $isOperasionalSewaActive ? 'true' : 'false' }}" aria-controls="submenuOperasionalSewa">
                <i class="bi bi-calendar2-check sk-nav-icon"></i>
                <span>Operasional Sewa</span>
                <i class="bi bi-chevron-right sk-chevron"></i>
            </a>
            <div class="collapse {{ $isOperasionalSewaActive ? 'show' : '' }}" id="submenuOperasionalSewa">
                <ul class="sk-submenu">
                    @if($authUser->canAccessMenu('bookings'))
                    <li>
                        <a class="sk-submenu-link sidebar-sublink {{ request()->routeIs('dashboard.bookings.*') ? 'active' : '' }}" href="{{ route('dashboard.bookings.index') }}">
                            Pemesanan (Booking)
                        </a>
                    </li>
                    @endif
                    @if($authUser->canAccessMenu('invoices'))
                    <li>
                        <a class="sk-submenu-link sidebar-sublink {{ request()->routeIs('dashboard.invoices.*') ? 'active' : '' }}" href="{{ route('dashboard.invoices.index') }}">
                            Tagihan (Invoice)
                        </a>
                    </li>
                    @endif
                    @if($authUser->canAccessMenu('pelunasan'))
                    <li>
                        <a class="sk-submenu-link sidebar-sublink {{ request()->routeIs('dashboard.pelunasan.*') ? 'active' : '' }}" href="{{ route('dashboard.pelunasan.index') }}">
                            Pelunasan DP
                        </a>
                    </li>
                    @endif
                    @if($authUser->canAccessMenu('payments'))
                    <li>
                        <a class="sk-submenu-link sidebar-sublink {{ request()->routeIs('dashboard.payments.*') ? 'active' : '' }}" href="{{ route('dashboard.payments.index') }}">
                            Verifikasi Pembayaran
                        </a>
                    </li>
                    @endif
                    @if($authUser->canAccessMenu('deposits'))
                    <li>
                        <a class="sk-submenu-link sidebar-sublink {{ request()->routeIs('dashboard.deposits.index', 'dashboard.deposits.show') ? 'active' : '' }}" href="{{ route('dashboard.deposits.index') }}">
                            Uang Jaminan (Deposit)
                        </a>
                    </li>
                    @endif
                    @if($authUser->canAccessMenu('settlements'))
                    <li>
                        <a class="sk-submenu-link sidebar-sublink {{ request()->routeIs('dashboard.deposits.settlements.*') ? 'active' : '' }}" href="{{ route('dashboard.deposits.settlements.index') }}">
                            Penyelesaian Check-Out
                        </a>
                    </li>
                    @endif
                    @if($authUser->canAccessMenu('announcements'))
                    <li>
                        <a class="sk-submenu-link sidebar-sublink {{ request()->routeIs('dashboard.announcements.*') ? 'active' : '' }}" href="{{ route('dashboard.announcements.index') }}">
                            Papan Pengumuman
                        </a>
                    </li>
                    @endif
                </ul>
            </div>
            @endif

            <!-- 4. OPERASIONAL ASET -->
            @if($authUser->canAccessAnyMenu(['utility_readings', 'inspections', 'maintenance', 'complaints', 'housekeeping']))
            @php
                $isOperasionalAsetActive = request()->routeIs(
                    'dashboard.utilities.readings.*',
                    'dashboard.inspections.*',
                    'dashboard.maintenance.*',
                    'dashboard.complaints.*',
                    'dashboard.housekeeping.*'
                );
            @endphp
            <a class="sk-nav-link {{ $isOperasionalAsetActive ? 'active' : '' }}" data-bs-toggle="collapse" href="#submenuOperasionalAset" role="button" aria-expanded="{{ $isOperasionalAsetActive ? 'true' : 'false' }}" aria-controls="submenuOperasionalAset">
                <i class="bi bi-tools sk-nav-icon"></i>
                <span>Operasional Aset</span>
                <i class="bi bi-chevron-right sk-chevron"></i>
            </a>
            <div class="collapse {{ $isOperasionalAsetActive ? 'show' : '' }}" id="submenuOperasionalAset">
                <ul class="sk-submenu">
                    @if($authUser->canAccessMenu('utility_readings'))
                    <li>
                        <a class="sk-submenu-link sidebar-sublink {{ request()->routeIs('dashboard.utilities.readings.*') ? 'active' : '' }}" href="{{ route('dashboard.utilities.readings.index') }}">
                            Pencatatan Meter & Review
                        </a>
                    </li>
                    @endif
                    @if($authUser->canAccessMenu('inspections'))
                    <li>
                        <a class="sk-submenu-link sidebar-sublink {{ request()->routeIs('dashboard.inspections.*') ? 'active' : '' }}" href="{{ route('dashboard.inspections.index') }}">
                            Inspeksi Kamar
                        </a>
                    </li>
                    @endif
                    @if($authUser->canAccessMenu('maintenance'))
                    <li>
                        <a class="sk-submenu-link sidebar-sublink {{ request()->routeIs('dashboard.maintenance.*') ? 'active' : '' }}" href="{{ route('dashboard.maintenance.index') }}">
                            Perbaikan (Maintenance)
                        </a>
                    </li>
                    @endif
                    @if($authUser->canAccessMenu('complaints'))
                    <li>
                        <a class="sk-submenu-link sidebar-sublink {{ request()->routeIs('dashboard.complaints.*') ? 'active' : '' }}" href="{{ route('dashboard.complaints.index') }}">
                            Keluhan Penghuni
                        </a>
                    </li>
                    @endif
                    @if($authUser->canAccessMenu('housekeeping'))
                    <li>
                        <a class="sk-submenu-link sidebar-sublink {{ request()->routeIs('dashboard.housekeeping.*') ? 'active' : '' }}" href="{{ route('dashboard.housekeeping.index') }}">
                            Kebersihan (Housekeeping)
                        </a>
                    </li>
                    @endif
                </ul>
            </div>
            @endif

            <!-- 5. KEUANGAN & LAPORAN -->
            @if($authUser->canAccessAnyMenu(['finance', 'expenses', 'reports', 'accounting']))
            @php
                $isKeuanganActive = request()->routeIs(
                    'dashboard.finance.*',
                    'dashboard.expenses.index',
                    'dashboard.expenses.create',
                    'dashboard.expenses.show',
                    'dashboard.expenses.edit',
                    'dashboard.reports.*',
                    'dashboard.accounting.*'
                );
            @endphp
            <a class="sk-nav-link {{ $isKeuanganActive ? 'active' : '' }}" data-bs-toggle="collapse" href="#submenuKeuangan" role="button" aria-expanded="{{ $isKeuanganActive ? 'true' : 'false' }}" aria-controls="submenuKeuangan">
                <i class="bi bi-graph-up-arrow sk-nav-icon"></i>
                <span>Keuangan & Laporan</span>
                @if(!$hasFinanceAccess)
                    <span class="sk-badge-pro ms-auto me-1"><i class="bi bi-lock-fill"></i> PRO</span>
                @endif
                <i class="bi bi-chevron-right sk-chevron {{ !$hasFinanceAccess ? 'ms-0' : '' }}"></i>
            </a>
            <div class="collapse {{ $isKeuanganActive ? 'show' : '' }}" id="submenuKeuangan">
                <ul class="sk-submenu">
                    @if($authUser->canAccessMenu('finance'))
                    <li>
                        <a class="sk-submenu-link sidebar-sublink d-flex align-items-center justify-content-between {{ !$hasFinanceAccess ? 'sk-nav-locked' : '' }} {{ request()->routeIs('dashboard.finance.*') ? 'active' : '' }}" href="{{ route('dashboard.finance.index') }}">
                            <span>Dashboard Keuangan</span>
                            @if(!$hasFinanceAccess)<i class="bi bi-lock-fill small text-muted"></i>@endif
                        </a>
                    </li>
                    @endif
                    @if($authUser->canAccessMenu('expenses'))
                    <li>
                        <a class="sk-submenu-link sidebar-sublink {{ request()->routeIs('dashboard.expenses.index', 'dashboard.expenses.create', 'dashboard.expenses.show', 'dashboard.expenses.edit') ? 'active' : '' }}" href="{{ route('dashboard.expenses.index') }}">
                            Pengeluaran Operasional
                        </a>
                    </li>
                    @endif
                    @if($authUser->canAccessMenu('reports'))
                    <li>
                        <a class="sk-submenu-link sidebar-sublink {{ request()->routeIs('dashboard.reports.income') ? 'active' : '' }}" href="{{ route('dashboard.reports.income') }}">
                            Laporan Pendapatan
                        </a>
                    </li>
                    <li>
                        <a class="sk-submenu-link sidebar-sublink {{ request()->routeIs('dashboard.reports.expenses') ? 'active' : '' }}" href="{{ route('dashboard.reports.expenses') }}">
                            Laporan Pengeluaran
                        </a>
                    </li>
                    <li>
                        <a class="sk-submenu-link sidebar-sublink {{ request()->routeIs('dashboard.reports.cash-flow') ? 'active' : '' }}" href="{{ route('dashboard.reports.cash-flow') }}">
                            Laporan Arus Kas
                        </a>
                    </li>
                    <li>
                        <a class="sk-submenu-link sidebar-sublink {{ request()->routeIs('dashboard.reports.receivables') ? 'active' : '' }}" href="{{ route('dashboard.reports.receivables') }}">
                            Laporan Piutang & Aging
                        </a>
                    </li>
                    <li>
                        <a class="sk-submenu-link sidebar-sublink {{ request()->routeIs('dashboard.reports.operating-summary') ? 'active' : '' }}" href="{{ route('dashboard.reports.operating-summary') }}">
                            Ringkasan Hasil Usaha
                        </a>
                    </li>
                    @endif
                    @if($authUser->canAccessMenu('accounting'))
                    <li>
                        <a class="sk-submenu-link sidebar-sublink {{ request()->routeIs('dashboard.accounting.coa') ? 'active' : '' }}" href="{{ route('dashboard.accounting.coa') }}">
                            Bagan Akun (COA)
                        </a>
                    </li>
                    <li>
                        <a class="sk-submenu-link sidebar-sublink {{ request()->routeIs('dashboard.accounting.journals.*') ? 'active' : '' }}" href="{{ route('dashboard.accounting.journals.index') }}">
                            Jurnal Umum
                        </a>
                    </li>
                    <li>
                        <a class="sk-submenu-link sidebar-sublink {{ request()->routeIs('dashboard.accounting.reports.trial-balance') ? 'active' : '' }}" href="{{ route('dashboard.accounting.reports.trial-balance') }}">
                            Neraca Saldo
                        </a>
                    </li>
                    <li>
                        <a class="sk-submenu-link sidebar-sublink {{ request()->routeIs('dashboard.accounting.reports.income-statement') ? 'active' : '' }}" href="{{ route('dashboard.accounting.reports.income-statement') }}">
                            Laporan Laba Rugi
                        </a>
                    </li>
                    <li>
                        <a class="sk-submenu-link sidebar-sublink {{ request()->routeIs('dashboard.accounting.reports.balance-sheet') ? 'active' : '' }}" href="{{ route('dashboard.accounting.reports.balance-sheet') }}">
                            Neraca Keuangan
                        </a>
                    </li>
                    <li>
                        <a class="sk-submenu-link sidebar-sublink {{ request()->routeIs('dashboard.accounting.reports.reconciliation') ? 'active' : '' }}" href="{{ route('dashboard.accounting.reports.reconciliation') }}">
                            Rekonsiliasi Subledger
                        </a>
                    </li>
                    @endif
                </ul>
            </div>
            @endif
        </nav>

        <!-- SaaS Free Plan Quota Widget in Sidebar -->
        @if($sidebarUsage && $sidebarUsage['is_free'] && !$authUser->isMasterAdmin())
        @php
            $roomPct = $sidebarUsage['max_rooms'] ? min(100, round(($sidebarUsage['rooms_count'] / $sidebarUsage['max_rooms']) * 100)) : 0;
        @endphp
        <div class="sk-sidebar-quota">
            <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="fw-bold small">Paket Free</span>
                <span class="small fw-semibold text-primary-teal">{{ $sidebarUsage['rooms_count'] }}/{{ $sidebarUsage['max_rooms'] }} Kamar</span>
            </div>
            <div class="progress mb-2" style="height: 6px;">
                <div class="progress-bar {{ $roomPct >= 100 ? 'bg-danger' : 'bg-primary-teal' }}" style="width: {{ $roomPct }}%"></div>
            </div>
            <a href="{{ route('dashboard.subscription.index') }}" class="btn btn-sm btn-primary-teal w-100 rounded-3 py-1" style="font-size: 0.78rem;">
                <i class="bi bi-rocket-takeoff me-1"></i> Upgrade ke Pro
            </a>
        </div>
        @endif

        <!-- Sidebar User Footer -->
        <div class="sk-sidebar-footer">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <div class="sk-avatar">{{ strtoupper(substr($authUser->name, 0, 2)) }}</div>
                    <div class="min-w-0">
                        <div class="fw-semibold small text-truncate">{{ $authUser->name }}</div>
                        <div class="text-muted text-truncate" style="font-size: 0.72rem;">{{ $authUser->role?->label() ?? 'Pengguna' }}</div>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-danger border-0 px-2" title="Keluar">
                        <i class="bi bi-power"></i>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Main Workspace -->
    <div class="sk-main">
        <!-- Sticky Topbar -->
        <header class="sk-topbar">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <button type="button" class="btn btn-sm btn-outline-secondary d-xl-none" id="sidebarToggleBtn" aria-label="Buka Menu">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div class="min-w-0">
                    <h5 class="mb-0 fw-bold text-truncate">@yield('title', 'Dashboard')</h5>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                @if($authUser->isMasterAdmin())
                    <a href="{{ route('dashboard.saas.index') }}" class="sk-badge-master text-decoration-none d-none d-sm-inline-flex">
                        <i class="bi bi-shield-fill-check"></i> Master Admin
                    </a>
                @elseif($sidebarUsage)
                    <a href="{{ route('dashboard.subscription.index') }}" class="{{ $sidebarUsage['is_pro'] ? 'sk-badge-pro' : 'sk-badge-free' }} text-decoration-none d-none d-sm-inline-flex">
                        <i class="bi {{ $sidebarUsage['is_pro'] ? 'bi-stars' : 'bi-box' }}"></i>
                        {{ $sidebarUsage['plan']->name }}
                    </a>
                @endif

                <a href="{{ route('public.catalog') }}" target="_blank" class="btn btn-sm btn-outline-teal d-none d-md-inline-flex align-items-center gap-1 rounded-3">
                    <i class="bi bi-shop"></i> Marketplace
                </a>

                <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" id="themeToggleBtn" title="Ganti Mode Gelap/Terang" aria-label="Ganti Tema">
                    <i class="bi bi-moon-stars" id="themeToggleIcon"></i>
                </button>

                <div class="dropdown">
                    <button type="button" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-2 rounded-3 px-2 py-1" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="sk-avatar" style="width: 28px; height: 28px; font-size: 0.72rem;">{{ strtoupper(substr($authUser->name, 0, 2)) }}</span>
                        <span class="d-none d-lg-inline small fw-semibold">{{ $authUser->name }}</span>
                        <i class="bi bi-chevron-down small"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border rounded-4 p-2" style="min-width: 230px;">
                        <li class="px-2 py-2">
                            <div class="fw-bold small">{{ $authUser->name }}</div>
                            <div class="text-muted" style="font-size: 0.76rem;">{{ $authUser->email }}</div>
                            <span class="badge bg-teal-subtle mt-1">{{ $authUser->role?->label() ?? 'Pengguna' }}</span>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li>
                            <a class="dropdown-item rounded-3 small py-2" href="{{ route('dashboard.index') }}">
                                <i class="bi bi-grid-1x2 me-2"></i> Dashboard Utama
                            </a>
                        </li>
                        @if($authUser->isMasterAdmin())
                        <li>
                            <a class="dropdown-item rounded-3 small py-2" href="{{ route('dashboard.saas.index') }}">
                                <i class="bi bi-cpu me-2"></i> Command Center SaaS
                            </a>
                        </li>
                        @elseif(!$authUser->isTenant())
                        <li>
                            <a class="dropdown-item rounded-3 small py-2" href="{{ route('dashboard.subscription.index') }}">
                                <i class="bi bi-stars me-2"></i> Paket & Langganan
                            </a>
                        </li>
                        @endif
                        <li>
                            <a class="dropdown-item rounded-3 small py-2" href="{{ route('public.catalog') }}" target="_blank">
                                <i class="bi bi-shop me-2"></i> Marketplace Publik
                            </a>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST" class="m-0">
                                @csrf
                                <button type="submit" class="dropdown-item rounded-3 small py-2 text-danger">
                                    <i class="bi bi-power me-2"></i> Keluar (Logout)
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Page Content -->
        <main class="sk-content">
            @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 rounded-3 mb-4" role="alert">
                <i class="bi bi-check-circle-fill"></i>
                <div>{{ session('success') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
            @endif

            @if(session('info'))
            <div class="alert alert-info alert-dismissible fade show d-flex align-items-center gap-2 rounded-3 mb-4" role="alert">
                <i class="bi bi-info-circle-fill"></i>
                <div>{{ session('info') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
            @endif

            @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 rounded-3 mb-4" role="alert">
                <i class="bi bi-exclamation-octagon-fill"></i>
                <div>{{ session('error') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
            @endif

            @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show rounded-3 mb-4" role="alert">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <strong>Mohon periksa kembali input Anda:</strong>
                </div>
                <ul class="mb-0 ps-4 small">
                    @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
            @endif

            @yield('content')
        </main>

        <!-- Footer -->
        <footer class="sk-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>&copy; {{ date('Y') }} <strong>SewaHunian</strong>. Temukan Hunian Terbaik untukmu.</div>
            <div class="d-flex align-items-center gap-3">
                <a href="{{ route('public.catalog') }}" target="_blank" class="text-decoration-none text-muted">Marketplace</a>
                <span class="text-muted">v3.0 SaaS</span>
            </div>
        </footer>
    </div>
</div>

<!-- Bootstrap 5.3.3 Bundle JS (Popper Included) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
(function () {
    function syncThemeIcon(theme) {
        var icon = document.getElementById('themeToggleIcon');
        if (!icon) return;
        icon.className = theme === 'dark' ? 'bi bi-sun-fill text-warning' : 'bi bi-moon-stars';
    }

    function updateCharts(isDark) {
        if (!window.Chart || !window.Chart.defaults) return;
        window.Chart.defaults.color = isDark ? '#94a3b8' : '#64748b';
        window.Chart.defaults.borderColor = isDark ? 'rgba(255,255,255,0.08)' : 'rgba(15,23,42,0.06)';
        if (window.Chart.instances) {
            Object.values(window.Chart.instances).forEach(function (chart) {
                try { chart.update(); } catch (e) {}
            });
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        var currentTheme = document.documentElement.getAttribute('data-bs-theme') || 'light';
        syncThemeIcon(currentTheme);
        updateCharts(currentTheme === 'dark');

        var toggleBtn = document.getElementById('themeToggleBtn');
        if (toggleBtn) {
            toggleBtn.addEventListener('click', function () {
                var nowTheme = document.documentElement.getAttribute('data-bs-theme') || 'light';
                var nextTheme = nowTheme === 'dark' ? 'light' : 'dark';
                document.documentElement.setAttribute('data-bs-theme', nextTheme);
                document.documentElement.setAttribute('data-theme', nextTheme);
                localStorage.setItem('simkos_theme', nextTheme);
                syncThemeIcon(nextTheme);
                updateCharts(nextTheme === 'dark');
                window.dispatchEvent(new CustomEvent('themeChanged', { detail: { theme: nextTheme } }));
            });
        }

        // Mobile Sidebar Drawer Toggle
        var openBtn = document.getElementById('sidebarToggleBtn');
        var closeBtn = document.getElementById('sidebarCloseBtn');
        var backdrop = document.getElementById('sidebarBackdrop');

        function closeSidebar() { document.body.classList.remove('sk-sidebar-open'); }
        function openSidebar() { document.body.classList.add('sk-sidebar-open'); }

        if (openBtn) openBtn.addEventListener('click', openSidebar);
        if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
        if (backdrop) backdrop.addEventListener('click', closeSidebar);

        // Anti-double submit on forms
        document.querySelectorAll('form').forEach(function (form) {
            form.addEventListener('submit', function () {
                if (!form.checkValidity || form.checkValidity()) {
                    form.querySelectorAll('button[type="submit"]').forEach(function (btn) {
                        if (!btn.disabled && !btn.classList.contains('no-disable-on-submit')) {
                            setTimeout(function () {
                                btn.disabled = true;
                            }, 20);
                        }
                    });
                }
            });
        });
    });
})();
</script>
@stack('scripts')
</body>
</html>
