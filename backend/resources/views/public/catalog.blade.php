@extends('layouts.public')

@section('title', 'Katalog Kamar Kos & Guesthouse')

@section('content')
<div class="container">
    <!-- Hero / Headline -->
    <div class="sk-pub-hero mb-4">
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <div class="sk-hero-pill mb-3">
                    <i class="bi bi-patch-check-fill text-info"></i>
                    Properti Terverifikasi Master Admin • Harga Transparan
                </div>
                <h1 class="display-6 fw-bold mb-2">Temukan Kamar Kos & Guesthouse Nyaman</h1>
                <p class="mb-0 text-white-50 fs-6" style="max-width: 600px;">
                    Pilih hunian terbaik dari mitra terverifikasi, cek ketersediaan tanggal secara real-time, dan ajukan pemesanan online dalam hitungan detik.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <div class="d-inline-flex flex-column align-items-lg-end gap-2">
                    <div class="small text-white-50">Punya kos atau guesthouse sendiri?</div>
                    <a href="{{ route('register') }}" class="btn btn-light text-dark fw-bold rounded-3 px-4 py-2 shadow-sm">
                        <i class="bi bi-building-add text-primary-teal me-1"></i> Daftarkan Properti (Gratis)
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="sk-filter-card mb-4">
        <form action="{{ route('public.catalog') }}" method="GET">
            <div class="row g-2 align-items-end">
                <div class="col-lg-2 col-md-4 col-sm-6">
                    <label class="form-label text-muted small fw-semibold mb-1">Kota / Lokasi</label>
                    <select name="city" class="form-select form-select-sm">
                        <option value="">Semua Kota</option>
                        @foreach($cities as $city)
                            <option value="{{ $city }}" {{ request('city') == $city ? 'selected' : '' }}>{{ $city }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-2 col-md-4 col-sm-6">
                    <label class="form-label text-muted small fw-semibold mb-1">Properti</label>
                    <select name="property_id" class="form-select form-select-sm">
                        <option value="">Semua Properti</option>
                        @foreach($properties as $prop)
                            <option value="{{ $prop->id }}" {{ request('property_id') == $prop->id ? 'selected' : '' }}>{{ $prop->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-2 col-md-4 col-sm-6">
                    <label class="form-label text-muted small fw-semibold mb-1">Tipe Kamar</label>
                    <select name="room_type_id" class="form-select form-select-sm">
                        <option value="">Semua Tipe</option>
                        @foreach($roomTypes as $rt)
                            <option value="{{ $rt->id }}" {{ request('room_type_id') == $rt->id ? 'selected' : '' }}>{{ $rt->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-lg-2 col-md-4 col-sm-6">
                    <label class="form-label text-muted small fw-semibold mb-1">Model Sewa</label>
                    <select name="rental_type" class="form-select form-select-sm">
                        <option value="monthly" {{ request('rental_type', 'monthly') == 'monthly' ? 'selected' : '' }}>Bulanan (Kos)</option>
                        <option value="daily" {{ request('rental_type') == 'daily' ? 'selected' : '' }}>Harian (Guesthouse)</option>
                        <option value="weekly" {{ request('rental_type') == 'weekly' ? 'selected' : '' }}>Mingguan</option>
                        <option value="yearly" {{ request('rental_type') == 'yearly' ? 'selected' : '' }}>Tahunan</option>
                    </select>
                </div>

                <div class="col-lg-2 col-md-4 col-sm-6">
                    <label class="form-label text-muted small fw-semibold mb-1">Harga Maks / Bln</label>
                    <select name="max_price" class="form-select form-select-sm">
                        <option value="">Tanpa Batas</option>
                        <option value="1000000" {{ request('max_price') == '1000000' ? 'selected' : '' }}>&lt; Rp 1 Jt</option>
                        <option value="2000000" {{ request('max_price') == '2000000' ? 'selected' : '' }}>&lt; Rp 2 Jt</option>
                        <option value="3000000" {{ request('max_price') == '3000000' ? 'selected' : '' }}>&lt; Rp 3 Jt</option>
                        <option value="5000000" {{ request('max_price') == '5000000' ? 'selected' : '' }}>&lt; Rp 5 Jt</option>
                    </select>
                </div>

                <div class="col-lg-2 col-md-4 col-sm-6 d-flex gap-1 align-items-end">
                    <div class="dropdown">
                        <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" data-bs-auto-close="outside" title="Pilih Tanggal Masuk/Keluar (Opsional)">
                            <i class="bi bi-calendar3"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end p-3 shadow-lg rounded-3 border" style="min-width: 280px; z-index: 1050;">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="fw-bold small">Filter Tanggal Sewa</span>
                            </div>
                            <div class="mb-2">
                                <label class="form-label text-muted small mb-1">Rencana Tanggal Masuk</label>
                                <input type="date" name="start_date" class="form-control form-control-sm" value="{{ request('start_date') }}" min="{{ date('Y-m-d') }}">
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-muted small mb-1">Rencana Tanggal Keluar</label>
                                <input type="date" name="end_date" class="form-control form-control-sm" value="{{ request('end_date') }}" min="{{ date('Y-m-d') }}">
                            </div>
                            <button type="submit" class="btn btn-sm btn-teal w-100">
                                <i class="bi bi-check2 me-1"></i> Terapkan
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-sm btn-teal flex-grow-1" title="Terapkan Filter">
                        <i class="bi bi-funnel me-1"></i> Filter
                    </button>
                    <a href="{{ route('public.catalog') }}" class="btn btn-sm btn-outline-secondary" title="Reset Filter">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Room Cards Grid -->
    <div class="row g-4 mb-4">
        @forelse($rooms as $room)
        <div class="col-lg-4 col-md-6">
            <div class="card sk-room-card h-100 d-flex flex-column">
                <!-- Room Card Cover -->
                <div class="sk-room-cover">
                    <i class="bi bi-door-open fs-1 text-primary-teal opacity-50"></i>
                    <div class="position-absolute top-0 start-0 m-2">
                        <span class="sk-verified-chip">
                            <i class="bi bi-patch-check-fill text-info"></i> Terverifikasi
                        </span>
                    </div>
                    <div class="position-absolute top-0 end-0 m-2">
                        @if(isset($room->is_available_for_period))
                            @if($room->is_available_for_period)
                                <span class="badge badge-available px-2 py-1 rounded-pill"><i class="bi bi-check-circle me-1"></i> Tersedia</span>
                            @else
                                <span class="badge text-bg-danger px-2 py-1 rounded-pill"><i class="bi bi-x-circle me-1"></i> Terisi</span>
                            @endif
                        @else
                            <span class="badge badge-available px-2 py-1 rounded-pill"><i class="bi bi-check2"></i> Siap Dipesan</span>
                        @endif
                    </div>
                    <div class="position-absolute bottom-0 start-0 m-2">
                        <span class="sk-verified-chip">
                            <i class="bi bi-geo-alt-fill text-warning"></i> {{ $room->property->city ?? 'Indonesia' }}
                        </span>
                    </div>
                </div>

                <div class="card-body p-3 flex-grow-1 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <div>
                            <div class="text-muted small fw-semibold text-uppercase" style="font-size: 0.72rem;">{{ $room->property->name }}</div>
                            <h5 class="card-title fw-bold mb-0">Kamar {{ $room->room_number }}</h5>
                        </div>
                        <span class="badge bg-body-secondary text-body rounded-pill">Lt. {{ $room->floor }}</span>
                    </div>

                    <div class="text-muted small mb-3">{{ $room->roomType->name }} &bull; Maks {{ $room->roomType->max_occupants }} Orang</div>

                    <!-- Facilities Chips -->
                    <div class="d-flex flex-wrap gap-1 mb-3">
                        @if(is_array($room->roomType->facilities))
                            @foreach(array_slice($room->roomType->facilities, 0, 3) as $fac)
                                <span class="sk-facility-chip">{{ $fac }}</span>
                            @endforeach
                            @if(count($room->roomType->facilities) > 3)
                                <span class="sk-facility-chip">+{{ count($room->roomType->facilities) - 3 }}</span>
                            @endif
                        @endif
                    </div>

                    <!-- Pricing Info -->
                    <div class="mt-auto pt-3 border-top">
                        <div class="d-flex justify-content-between align-items-baseline mb-1">
                            <span class="text-muted small">Sewa Bulanan</span>
                            <span class="fw-bold text-primary-teal fs-6">Rp {{ number_format($room->roomType->base_price_monthly, 0, ',', '.') }} <small class="text-muted fw-normal">/bln</small></span>
                        </div>
                        @if($room->roomType->base_price_daily > 0)
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted small">Sewa Harian</span>
                            <span class="fw-semibold text-muted small">Rp {{ number_format($room->roomType->base_price_daily, 0, ',', '.') }} /malam</span>
                        </div>
                        @endif

                        @if($room->property->dp_required)
                            <div class="mb-2">
                                <span class="badge badge-dp small rounded-pill">
                                    <i class="bi bi-info-circle me-1"></i> DP:
                                    @if($room->property->dp_type === 'percentage')
                                        {{ $room->property->dp_percentage }}%
                                    @else
                                        Rp {{ number_format($room->property->dp_amount, 0, ',', '.') }}
                                    @endif
                                </span>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="card-footer border-0 bg-transparent pt-0 pb-3 px-3">
                    <div class="row g-2">
                        <div class="col-6">
                            <a href="{{ route('public.rooms.show', ['id' => $room->id, 'start_date' => request('start_date'), 'end_date' => request('end_date'), 'rental_type' => request('rental_type', 'monthly')]) }}" class="btn btn-sm btn-outline-secondary w-100">
                                Detail Kamar
                            </a>
                        </div>
                        <div class="col-6">
                            @if(!isset($room->is_available_for_period) || $room->is_available_for_period)
                                <button type="button" 
                                    class="btn btn-sm btn-teal w-100 btn-ajukan-sewa"
                                    data-bs-toggle="modal" 
                                    data-bs-target="#rentalModelModal"
                                    data-room-id="{{ $room->id }}"
                                    data-room-number="{{ $room->room_number }}"
                                    data-floor="{{ $room->floor }}"
                                    data-property-name="{{ $room->property->name }}"
                                    data-property-type="{{ $room->property->type }}"
                                    data-property-city="{{ $room->property->city }}"
                                    data-room-type="{{ $room->roomType->name }}"
                                    data-max-occupants="{{ $room->roomType->max_occupants }}"
                                    data-price-monthly="{{ $room->roomType->base_price_monthly }}"
                                    data-price-daily="{{ $room->roomType->base_price_daily }}"
                                    data-price-yearly="{{ $room->roomType->base_price_yearly ?? ($room->roomType->base_price_monthly * 12) }}"
                                    data-dp-required="{{ $room->property->dp_required ? 1 : 0 }}"
                                    data-dp-type="{{ $room->property->dp_type }}"
                                    data-dp-amount="{{ $room->property->dp_amount }}"
                                    data-dp-percentage="{{ $room->property->dp_percentage }}">
                                    Ajukan Sewa
                                </button>
                            @else
                                <button class="btn btn-sm btn-secondary w-100" disabled>
                                    Tidak Tersedia
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @empty
        <div class="col-12 text-center py-5">
            <div class="text-muted mb-3">
                <i class="bi bi-search fs-1"></i>
            </div>
            <h5 class="fw-bold">Tidak ada kamar yang cocok dengan kriteria filter</h5>
            <p class="text-muted">Coba ubah tanggal pemesanan, rentang harga, atau pilih properti lain.</p>
            <a href="{{ route('public.catalog') }}" class="btn btn-teal btn-sm">Lihat Semua Kamar</a>
        </div>
        @endforelse
    </div>

    <!-- Pagination -->
    <div class="d-flex justify-content-center mb-5">
        {{ $rooms->links() }}
    </div>

    <!-- SaaS Owner Callout -->
    <div class="sk-saas-cta mb-3">
        <div class="row align-items-center g-3">
            <div class="col-lg-8">
                <span class="badge bg-white bg-opacity-25 text-white mb-2">Platform SaaS Manajemen Kos & Guesthouse</span>
                <h3 class="fw-bold mb-1">Kelola Kos Anda Secara Digital — Mulai Gratis Hingga 5 Kamar</h3>
                <p class="text-white-50 mb-0 small">
                    Catat booking, tagihan otomatis, kelola kamar & penghuni, serta ajukan penayangan properti Anda ke Marketplace terverifikasi. Upgrade ke Pro kapan saja untuk kamar unlimited & laporan akuntansi lengkap.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a href="{{ route('register') }}" class="btn btn-light text-dark fw-bold rounded-3 px-4 py-2">
                    <i class="bi bi-rocket-takeoff text-primary-teal me-1"></i> Mulai Gratis Sekarang
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Modal Ajukan Sewa & Pemilihan Model Sewa -->
<div class="modal fade" id="rentalModelModal" tabindex="-1" aria-labelledby="rentalModelModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom px-4 py-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="sk-pub-brand-icon" style="width: 36px; height: 36px; font-size: 0.95rem;">
                        <i class="bi bi-calendar-check"></i>
                    </span>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="rentalModelModalLabel">Pilih Model Sewa & Jadwal</h5>
                        <small class="text-muted" id="modalRoomSubtitle">Kamar &bull; Properti</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            
            <form action="{{ route('public.booking.create') }}" method="GET" id="rentalModelForm">
                <input type="hidden" name="room_id" id="modalRoomId" value="">
                
                <div class="modal-body p-4">
                    <!-- Preview Singkat Kamar -->
                    <div class="p-3 bg-light rounded-3 mb-4 border d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-3 d-flex align-items-center justify-content-center bg-teal-subtle text-teal" style="width: 48px; height: 48px; font-size: 1.4rem;">
                                <i class="bi bi-door-open-fill"></i>
                            </div>
                            <div>
                                <span class="text-muted small fw-semibold text-uppercase" id="modalPropertyName">Nama Properti</span>
                                <h5 class="fw-bold mb-0" id="modalRoomTitle">Kamar -</h5>
                                <small class="text-muted" id="modalRoomMeta">Tipe Kamar &bull; Kapasitas</small>
                            </div>
                        </div>
                        <div class="text-end">
                            <span class="badge badge-available px-3 py-2 fw-semibold">
                                <i class="bi bi-check2-circle me-1"></i> Siap Dipesan
                            </span>
                        </div>
                    </div>

                    <!-- Pilihan Model Sewa (Radio Cards) -->
                    <div class="mb-4">
                        <label class="form-label fw-bold mb-2">
                            <i class="bi bi-tag text-teal me-1"></i> 1. Pilih Model Sewa
                        </label>
                        <div class="row g-2" id="rentalTypeCardsContainer">
                            <!-- Bulanan -->
                            <div class="col-sm-6" id="cardMonthlyWrapper">
                                <label class="rental-type-card p-3 rounded-3 w-100 d-block cursor-pointer position-relative h-100 border" for="rentalMonthly">
                                    <input type="radio" name="rental_type" id="rentalMonthly" value="monthly" class="form-check-input position-absolute top-0 end-0 m-3" checked>
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <i class="bi bi-calendar3 text-teal fs-5"></i>
                                        <span class="fw-bold">Sewa Bulanan (Kos)</span>
                                    </div>
                                    <p class="text-muted small mb-2">Standar kontrak sewa kos bulanan.</p>
                                    <div class="fw-bold text-teal fs-5" id="modalPriceMonthly">Rp - <small class="text-muted fw-normal fs-6">/bln</small></div>
                                </label>
                            </div>

                            <!-- Harian -->
                            <div class="col-sm-6" id="cardDailyWrapper">
                                <label class="rental-type-card p-3 rounded-3 w-100 d-block cursor-pointer position-relative h-100 border" for="rentalDaily">
                                    <input type="radio" name="rental_type" id="rentalDaily" value="daily" class="form-check-input position-absolute top-0 end-0 m-3">
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <i class="bi bi-clock-history text-teal fs-5"></i>
                                        <span class="fw-bold">Sewa Harian (Guesthouse)</span>
                                    </div>
                                    <p class="text-muted small mb-2">Menginap singkat, transit, atau liburan.</p>
                                    <div class="fw-bold text-teal fs-5" id="modalPriceDaily">Rp - <small class="text-muted fw-normal fs-6">/malam</small></div>
                                </label>
                            </div>

                            <!-- Mingguan -->
                            <div class="col-sm-6" id="cardWeeklyWrapper">
                                <label class="rental-type-card p-3 rounded-3 w-100 d-block cursor-pointer position-relative h-100 border" for="rentalWeekly">
                                    <input type="radio" name="rental_type" id="rentalWeekly" value="weekly" class="form-check-input position-absolute top-0 end-0 m-3">
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <i class="bi bi-calendar-range text-teal fs-5"></i>
                                        <span class="fw-bold">Sewa Mingguan</span>
                                    </div>
                                    <p class="text-muted small mb-2">Paket sewa per 7 hari.</p>
                                    <div class="fw-bold text-teal fs-5" id="modalPriceWeekly">Rp - <small class="text-muted fw-normal fs-6">/minggu</small></div>
                                </label>
                            </div>

                            <!-- Tahunan -->
                            <div class="col-sm-6" id="cardYearlyWrapper">
                                <label class="rental-type-card p-3 rounded-3 w-100 d-block cursor-pointer position-relative h-100 border" for="rentalYearly">
                                    <input type="radio" name="rental_type" id="rentalYearly" value="yearly" class="form-check-input position-absolute top-0 end-0 m-3">
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <i class="bi bi-award text-teal fs-5"></i>
                                        <span class="fw-bold">Sewa Tahunan</span>
                                    </div>
                                    <p class="text-muted small mb-2">Hemat sewa jangka panjang (12 bulan).</p>
                                    <div class="fw-bold text-teal fs-5" id="modalPriceYearly">Rp - <small class="text-muted fw-normal fs-6">/tahun</small></div>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Pemilihan Periode Tanggal -->
                    <div class="mb-4">
                        <label class="form-label fw-bold mb-2">
                            <i class="bi bi-calendar-event text-teal me-1"></i> 2. Tentukan Tanggal Sewa
                        </label>
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="form-label small fw-semibold text-muted">Tanggal Masuk (Check-in)</label>
                                <input type="date" name="start_date" id="modalStartDate" class="form-control form-control-sm" min="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small fw-semibold text-muted">Tanggal Keluar (Check-out)</label>
                                <input type="date" name="end_date" id="modalEndDate" class="form-control form-control-sm" min="{{ date('Y-m-d') }}" required>
                            </div>
                        </div>

                        <!-- Shortcut Pilihan Durasi -->
                        <div class="mt-2 d-flex align-items-center gap-1 flex-wrap" id="modalDurationShortcuts">
                            <span class="text-muted small me-1">Pilihan Cepat:</span>
                        </div>
                    </div>

                    <!-- Estimasi & Info DP -->
                    <div class="p-3 bg-light rounded-3 border" id="modalEstimateBox">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="text-muted small">Durasi Sewa Terhitung:</span>
                            <span class="fw-bold" id="modalEstDuration">-</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="text-muted small">Estimasi Biaya Sewa:</span>
                            <span class="fw-bold text-teal fs-6" id="modalEstRate">Rp -</span>
                        </div>
                        <div id="modalDpSection" class="mt-2 pt-2 border-top d-none">
                            <span class="badge badge-dp small">
                                <i class="bi bi-shield-check me-1"></i> Ketentuan Uang Muka (DP): <span id="modalDpText">-</span>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-top px-4 py-3 bg-light">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-teal btn-sm px-4">
                        Lanjutkan Pengajuan Sewa <i class="bi bi-arrow-right ms-1"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('rentalModelModal');
    if (!modalEl) return;

    let currentRoomData = {};

    function formatRupiah(num) {
        return new Intl.NumberFormat('id-ID').format(Math.round(num));
    }

    function addDays(dateStr, days) {
        const d = new Date(dateStr);
        d.setDate(d.getDate() + days);
        return d.toISOString().split('T')[0];
    }

    function addMonths(dateStr, months) {
        const d = new Date(dateStr);
        d.setMonth(d.getMonth() + months);
        return d.toISOString().split('T')[0];
    }

    const startDateInput = document.getElementById('modalStartDate');
    const endDateInput = document.getElementById('modalEndDate');
    const rentalTypeRadios = document.querySelectorAll('input[name="rental_type"]');
    const durationShortcutsContainer = document.getElementById('modalDurationShortcuts');
    const estDurationEl = document.getElementById('modalEstDuration');
    const estRateEl = document.getElementById('modalEstRate');
    const dpSectionEl = document.getElementById('modalDpSection');
    const dpTextEl = document.getElementById('modalDpText');

    function getSelectedRentalType() {
        const checked = document.querySelector('input[name="rental_type"]:checked');
        return checked ? checked.value : 'monthly';
    }

    function updateEndDateForType(type, durationValue = 1) {
        const startVal = startDateInput.value || new Date().toISOString().split('T')[0];
        if (type === 'monthly') {
            endDateInput.value = addMonths(startVal, durationValue);
        } else if (type === 'daily') {
            endDateInput.value = addDays(startVal, durationValue);
        } else if (type === 'weekly') {
            endDateInput.value = addDays(startVal, durationValue * 7);
        } else if (type === 'yearly') {
            endDateInput.value = addMonths(startVal, durationValue * 12);
        }
    }

    function renderShortcuts(type) {
        durationShortcutsContainer.innerHTML = '<span class="text-muted small me-1">Pilihan Cepat:</span>';
        let options = [];
        if (type === 'monthly') {
            options = [{ label: '1 Bulan', val: 1 }, { label: '3 Bulan', val: 3 }, { label: '6 Bulan', val: 6 }, { label: '12 Bulan', val: 12 }];
        } else if (type === 'daily') {
            options = [{ label: '1 Malam', val: 1 }, { label: '2 Malam', val: 2 }, { label: '3 Malam', val: 3 }, { label: '7 Malam', val: 7 }];
        } else if (type === 'weekly') {
            options = [{ label: '1 Minggu', val: 1 }, { label: '2 Minggu', val: 2 }, { label: '3 Minggu', val: 3 }, { label: '4 Minggu', val: 4 }];
        } else if (type === 'yearly') {
            options = [{ label: '1 Tahun', val: 1 }, { label: '2 Tahun', val: 2 }];
        }

        options.forEach(opt => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-outline-secondary py-0 px-2 rounded-pill';
            btn.style.fontSize = '0.74rem';
            btn.textContent = opt.label;
            btn.addEventListener('click', function () {
                updateEndDateForType(type, opt.val);
                calculateEstimate();
            });
            durationShortcutsContainer.appendChild(btn);
        });
    }

    function calculateEstimate() {
        const start = new Date(startDateInput.value);
        const end = new Date(endDateInput.value);
        if (isNaN(start) || isNaN(end) || end <= start) {
            estDurationEl.textContent = 'Tanggal tidak valid';
            estRateEl.textContent = 'Rp -';
            return;
        }

        const diffTime = Math.abs(end - start);
        const days = Math.max(1, Math.ceil(diffTime / (1000 * 60 * 60 * 24)));
        const type = getSelectedRentalType();

        let rateAmount = 0;
        let durationText = '';

        if (type === 'daily') {
            rateAmount = (currentRoomData.priceDaily || 0) * days;
            durationText = days + ' Malam (' + days + ' Hari)';
        } else if (type === 'weekly') {
            const weeks = Math.max(1, Math.ceil(days / 7));
            const weeklyRate = currentRoomData.priceDaily > 0 
                ? (currentRoomData.priceDaily * 7 * 0.95) 
                : (currentRoomData.priceMonthly / 4);
            rateAmount = weeklyRate * weeks;
            durationText = weeks + ' Minggu (' + days + ' Hari)';
        } else if (type === 'yearly') {
            const years = Math.max(1, Math.ceil(days / 365));
            const yearlyRate = currentRoomData.priceYearly > 0 
                ? currentRoomData.priceYearly 
                : (currentRoomData.priceMonthly * 12);
            rateAmount = yearlyRate * years;
            durationText = years + ' Tahun (' + days + ' Hari)';
        } else {
            // monthly
            const months = Math.max(1, Math.ceil(days / 30));
            rateAmount = (currentRoomData.priceMonthly || 0) * months;
            durationText = months + ' Bulan (' + days + ' Hari)';
        }

        estDurationEl.textContent = durationText;
        estRateEl.textContent = 'Rp ' + formatRupiah(rateAmount);

        // DP Info
        if (currentRoomData.dpRequired) {
            dpSectionEl.classList.remove('d-none');
            let dpLabel = '';
            if (currentRoomData.dpType === 'percentage') {
                const dpVal = Math.round(rateAmount * (currentRoomData.dpPercentage / 100));
                dpLabel = currentRoomData.dpPercentage + '% (Est. Rp ' + formatRupiah(dpVal) + ')';
            } else {
                dpLabel = 'Rp ' + formatRupiah(currentRoomData.dpAmount);
            }
            dpTextEl.textContent = dpLabel;
        } else {
            dpSectionEl.classList.add('d-none');
        }
    }

    document.querySelectorAll('.btn-ajukan-sewa').forEach(btn => {
        btn.addEventListener('click', function () {
            currentRoomData = {
                roomId: this.dataset.roomId,
                roomNumber: this.dataset.roomNumber,
                floor: this.dataset.floor,
                propertyName: this.dataset.propertyName,
                propertyType: this.dataset.propertyType,
                propertyCity: this.dataset.propertyCity,
                roomType: this.dataset.roomType,
                maxOccupants: this.dataset.maxOccupants,
                priceMonthly: parseFloat(this.dataset.priceMonthly || 0),
                priceDaily: parseFloat(this.dataset.priceDaily || 0),
                priceYearly: parseFloat(this.dataset.priceYearly || 0),
                dpRequired: this.dataset.dpRequired === '1',
                dpType: this.dataset.dpType,
                dpAmount: parseFloat(this.dataset.dpAmount || 0),
                dpPercentage: parseFloat(this.dataset.dpPercentage || 0)
            };

            // Populate Room details
            document.getElementById('modalRoomId').value = currentRoomData.roomId;
            document.getElementById('modalRoomTitle').textContent = 'Kamar ' + currentRoomData.roomNumber;
            document.getElementById('modalRoomSubtitle').textContent = currentRoomData.propertyName + ' • ' + currentRoomData.roomType + ' (Lt. ' + currentRoomData.floor + ')';
            document.getElementById('modalPropertyName').textContent = currentRoomData.propertyName + ' (' + currentRoomData.propertyCity + ')';
            document.getElementById('modalRoomMeta').textContent = currentRoomData.roomType + ' • Maks ' + currentRoomData.maxOccupants + ' Orang';

            // Prices
            document.getElementById('modalPriceMonthly').innerHTML = 'Rp ' + formatRupiah(currentRoomData.priceMonthly) + ' <small class="text-muted fw-normal fs-6">/bln</small>';
            
            const cardDaily = document.getElementById('cardDailyWrapper');
            if (currentRoomData.priceDaily > 0) {
                cardDaily.classList.remove('d-none');
                document.getElementById('modalPriceDaily').innerHTML = 'Rp ' + formatRupiah(currentRoomData.priceDaily) + ' <small class="text-muted fw-normal fs-6">/malam</small>';
            } else {
                cardDaily.classList.add('d-none');
                // if daily was selected, reset to monthly
                if (document.getElementById('rentalDaily').checked) {
                    document.getElementById('rentalMonthly').checked = true;
                }
            }

            const weeklyRate = currentRoomData.priceDaily > 0 
                ? (currentRoomData.priceDaily * 7 * 0.95) 
                : (currentRoomData.priceMonthly / 4);
            document.getElementById('modalPriceWeekly').innerHTML = 'Rp ' + formatRupiah(weeklyRate) + ' <small class="text-muted fw-normal fs-6">/minggu</small>';

            const yearlyRate = currentRoomData.priceYearly > 0 
                ? currentRoomData.priceYearly 
                : (currentRoomData.priceMonthly * 12);
            document.getElementById('modalPriceYearly').innerHTML = 'Rp ' + formatRupiah(yearlyRate) + ' <small class="text-muted fw-normal fs-6">/tahun</small>';

            // Initial dates
            const todayStr = new Date().toISOString().split('T')[0];
            startDateInput.value = todayStr;
            
            // Initial model sewa
            const filterRentalType = "{{ request('rental_type', 'monthly') }}";
            const targetRadio = document.querySelector(`input[name="rental_type"][value="${filterRentalType}"]`);
            if (targetRadio && (!targetRadio.closest('#cardDailyWrapper') || currentRoomData.priceDaily > 0)) {
                targetRadio.checked = true;
            } else {
                document.getElementById('rentalMonthly').checked = true;
            }

            const activeType = getSelectedRentalType();
            updateEndDateForType(activeType, 1);
            renderShortcuts(activeType);
            calculateEstimate();
        });
    });

    rentalTypeRadios.forEach(radio => {
        radio.addEventListener('change', function () {
            const type = this.value;
            updateEndDateForType(type, 1);
            renderShortcuts(type);
            calculateEstimate();
        });
    });

    startDateInput.addEventListener('change', function () {
        const type = getSelectedRentalType();
        updateEndDateForType(type, 1);
        calculateEstimate();
    });

    endDateInput.addEventListener('change', function () {
        if (new Date(this.value) <= new Date(startDateInput.value)) {
            alert('Tanggal keluar harus setelah tanggal masuk.');
            updateEndDateForType(getSelectedRentalType(), 1);
        }
        calculateEstimate();
    });
});
</script>
@endpush
