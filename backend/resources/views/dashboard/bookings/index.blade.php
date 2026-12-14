@extends('layouts.app')

@section('title', 'Manajemen Pemesanan (Booking)')

@section('content')
<div class="container-fluid px-4 py-3">
    <!-- Header Page & CTA Tambah Booking -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h4 class="fw-bold text-dark mb-1">Manajemen Pemesanan Kamar</h4>
            <p class="text-muted small mb-0">Kelola reservasi, verifikasi uang muka, dan alur check-in calon penyewa.</p>
        </div>
        <div>
            @if(auth()->user()->hasRole('super_admin', 'owner', 'manager', 'receptionist'))
            <button type="button" class="btn btn-teal shadow-sm d-flex align-items-center gap-2" data-bs-toggle="offcanvas" data-bs-target="#createBookingDrawer" aria-controls="createBookingDrawer">
                <i class="bi bi-calendar-plus"></i>
                <span>Buat Pemesanan Baru</span>
            </button>
            @endif
        </div>
    </div>

    <!-- 5 KPI Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 kpi-card h-100">
                <div class="card-body p-3">
                    <span class="text-muted small fw-semibold">Total Pemesanan</span>
                    <h3 class="fw-bold text-dark mb-0 mt-1">{{ number_format($kpis['total']) }}</h3>
                </div>
            </div>
        </div>
        <div class="col-xl col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 kpi-card h-100 border-start border-warning border-4">
                <div class="card-body p-3">
                    <span class="text-muted small fw-semibold text-warning">Menunggu / Pending</span>
                    <h3 class="fw-bold text-warning mb-0 mt-1">{{ number_format($kpis['pending']) }}</h3>
                </div>
            </div>
        </div>
        <div class="col-xl col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 kpi-card h-100 border-start border-info border-4">
                <div class="card-body p-3">
                    <span class="text-muted small fw-semibold text-info">Terkonfirmasi (Siap Masuk)</span>
                    <h3 class="fw-bold text-info mb-0 mt-1">{{ number_format($kpis['confirmed']) }}</h3>
                </div>
            </div>
        </div>
        <div class="col-xl col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 kpi-card h-100 border-start border-success border-4">
                <div class="card-body p-3">
                    <span class="text-muted small fw-semibold text-success">Aktif (Ditempati)</span>
                    <h3 class="fw-bold text-success mb-0 mt-1">{{ number_format($kpis['active']) }}</h3>
                </div>
            </div>
        </div>
        <div class="col-xl col-md-4 col-sm-6">
            <div class="card border-0 shadow-sm rounded-3 kpi-card h-100 border-start border-secondary border-4">
                <div class="card-body p-3">
                    <span class="text-muted small fw-semibold text-secondary">Selesai (Check-Out)</span>
                    <h3 class="fw-bold text-secondary mb-0 mt-1">{{ number_format($kpis['completed']) }}</h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Bar Card -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body p-3">
            <form action="{{ route('dashboard.bookings.index') }}" method="GET">
                <div class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label text-muted small fw-semibold mb-1">Status Pemesanan</label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="">Semua Status</option>
                            @foreach(\App\Enums\BookingStatus::cases() as $st)
                                <option value="{{ $st->value }}" {{ request('status') === $st->value ? 'selected' : '' }}>
                                    {{ $st->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label text-muted small fw-semibold mb-1">Properti</label>
                        <select name="property_id" class="form-select form-select-sm">
                            <option value="">Semua Properti</option>
                            @foreach($properties as $prop)
                                <option value="{{ $prop->id }}" {{ request('property_id') == $prop->id ? 'selected' : '' }}>
                                    {{ $prop->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label text-muted small fw-semibold mb-1">Model Sewa</label>
                        <select name="rental_type" class="form-select form-select-sm">
                            <option value="">Semua Tipe</option>
                            <option value="monthly" {{ request('rental_type') === 'monthly' ? 'selected' : '' }}>Bulanan</option>
                            <option value="daily" {{ request('rental_type') === 'daily' ? 'selected' : '' }}>Harian</option>
                            <option value="weekly" {{ request('rental_type') === 'weekly' ? 'selected' : '' }}>Mingguan</option>
                            <option value="yearly" {{ request('rental_type') === 'yearly' ? 'selected' : '' }}>Tahunan</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label text-muted small fw-semibold mb-1">Pencarian</label>
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="Kode booking, nama, kamar..." value="{{ request('search') }}">
                    </div>

                    <div class="col-md-1 d-flex gap-1">
                        <button type="submit" class="btn btn-sm btn-teal w-100" title="Terapkan Filter">
                            <i class="bi bi-funnel"></i>
                        </button>
                        <a href="{{ route('dashboard.bookings.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Table Card -->
    <div class="card border-0 shadow-sm rounded-3">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-muted small">
                        <tr>
                            <th class="ps-3 py-3">Kode Booking</th>
                            <th>Penyewa / Calon Tamu</th>
                            <th>Properti & Kamar</th>
                            <th>Periode Sewa</th>
                            <th>Total & Uang Muka</th>
                            <th>Status</th>
                            <th class="pe-3 text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($bookings as $item)
                        <tr>
                            <td class="ps-3">
                                <a href="{{ route('dashboard.bookings.show', $item->id) }}" class="fw-bold text-teal text-decoration-none">
                                    {{ $item->booking_code }}
                                </a>
                                <small class="text-muted d-block">{{ $item->created_at->isoFormat('D MMM Y, HH:mm') }}</small>
                            </td>
                            <td>
                                <span class="fw-semibold text-dark">{{ $item->customer_name }}</span>
                                <div class="text-muted small">
                                    {{ $item->customer_phone ?: '-' }}
                                    @if($item->isGuest())
                                        <span class="badge bg-secondary-subtle text-secondary small py-0">Guest</span>
                                    @else
                                        <span class="badge bg-primary-subtle text-primary small py-0">Penyewa</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $item->property?->name ?? 'Properti' }}</div>
                                <small class="text-muted">Kamar {{ $item->room?->room_number ?? '-' }} ({{ $item->room?->roomType?->name ?? '-' }})</small>
                            </td>
                            <td>
                                <div>{{ $item->start_date->isoFormat('D MMM Y') }} &ndash; {{ $item->end_date->isoFormat('D MMM Y') }}</div>
                                <small class="text-muted text-capitalize">{{ $item->rental_type->value }}</small>
                            </td>
                            <td>
                                <div class="fw-bold text-dark">Rp {{ number_format($item->total_amount, 0, ',', '.') }}</div>
                                @if($item->down_payment_amount > 0)
                                    <small class="text-primary fw-semibold">DP: Rp {{ number_format($item->down_payment_amount, 0, ',', '.') }}</small>
                                @else
                                    <small class="text-muted">Tanpa DP</small>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-{{ $item->status->badgeClass() }} px-2 py-1">
                                    {{ $item->status->label() }}
                                </span>
                            </td>
                            <td class="pe-3 text-end">
                                <a href="{{ route('dashboard.bookings.show', $item->id) }}" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-eye me-1"></i> Detail
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-calendar-x fs-1 d-block mb-2"></i>
                                Belum ada data pemesanan kamar yang sesuai kriteria.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($bookings->hasPages())
        <div class="card-footer bg-white border-0 py-3">
            {{ $bookings->links() }}
        </div>
        @endif
    </div>
</div>

<!-- Right-Side Drawer: Buat Pemesanan Baru (drawer-lg) -->
<div class="offcanvas offcanvas-end drawer-lg" tabindex="-1" id="createBookingDrawer" aria-labelledby="createBookingDrawerLabel">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title fw-bold" id="createBookingDrawerLabel">
            <i class="bi bi-calendar-plus text-teal me-2"></i> Buat Pemesanan Baru
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>

    <form action="{{ route('dashboard.bookings.store') }}" method="POST" id="drawerBookingForm" enctype="multipart/form-data" class="d-flex flex-column flex-grow-1 overflow-hidden" style="min-height: 0;">
        @csrf
        <div class="offcanvas-body flex-grow-1" style="overflow-y: auto;">
            <!-- Tipe Pelanggan: Tenant Terdaftar vs Guest Baru -->
            <div class="mb-3">
                <label class="form-label small fw-semibold text-muted">Tipe Pelanggan</label>
                <div class="btn-group w-100" role="group">
                    <input type="radio" class="btn-check" name="customer_type" id="typeGuest" value="guest" checked onchange="toggleCustomerType()">
                    <label class="btn btn-outline-secondary btn-sm" for="typeGuest">Tamu / Guest Baru</label>

                    <input type="radio" class="btn-check" name="customer_type" id="typeTenant" value="tenant" onchange="toggleCustomerType()">
                    <label class="btn btn-outline-secondary btn-sm" for="typeTenant">Penyewa Terdaftar</label>
                </div>
            </div>

            <!-- Bagian Guest -->
            <div id="guestFields">
                <div class="mb-3">
                    <label for="drawer_guest_name" class="form-label small fw-semibold text-muted">Nama Tamu <span class="text-danger">*</span></label>
                    <input type="text" name="guest_name" id="drawer_guest_name" class="form-control form-control-sm" placeholder="Nama lengkap">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label for="drawer_guest_phone" class="form-label small fw-semibold text-muted">No. HP / WA <span class="text-danger">*</span></label>
                        <input type="tel" name="guest_phone" id="drawer_guest_phone" class="form-control form-control-sm" placeholder="0812...">
                    </div>
                    <div class="col-6">
                        <label for="drawer_guest_email" class="form-label small fw-semibold text-muted">Email <span class="text-danger">*</span></label>
                        <input type="email" name="guest_email" id="drawer_guest_email" class="form-control form-control-sm" placeholder="tamu@mail.com">
                    </div>
                </div>
                <div class="mb-3">
                    <label for="drawer_guest_id_card" class="form-label small fw-semibold text-muted">No. KTP / NIK (Opsional)</label>
                    <input type="text" name="guest_id_card" id="drawer_guest_id_card" class="form-control form-control-sm" placeholder="16 digit NIK">
                </div>
            </div>

            <!-- Bagian Tenant Terdaftar -->
            <div id="tenantFields" style="display: none;">
                <div class="mb-3">
                    <label for="drawer_user_id" class="form-label small fw-semibold text-muted">Pilih Akun Penyewa <span class="text-danger">*</span></label>
                    <select name="user_id" id="drawer_user_id" class="form-select form-select-sm">
                        <option value="">-- Pilih Penyewa --</option>
                        @foreach($tenants as $t)
                            <option value="{{ $t->id }}" data-name="{{ $t->name }}">{{ $t->name }} ({{ $t->email }} &bull; {{ $t->phone }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <hr class="my-3">

            <!-- Pilih Kamar & Model Sewa -->
            <div class="mb-3">
                <label for="drawer_room_id" class="form-label small fw-semibold text-muted">Pilih Properti & Kamar <span class="text-danger">*</span></label>
                <select name="room_id" id="drawer_room_id" class="form-select form-select-sm" required>
                    <option value="">-- Pilih Kamar --</option>
                    @foreach($properties as $p)
                        <optgroup label="{{ $p->name }} ({{ $p->city }})">
                            @foreach($p->rooms->where('is_active', true) as $r)
                                @php
                                    $priceMonthly = (float) ($r->roomType->base_price_monthly ?? 0);
                                    $priceDaily = (float) ($r->roomType->base_price_daily ?? 0);
                                    $priceYearly = (float) ($r->roomType->base_price_yearly ?? 0);
                                    $propDeposit = (float) ($p->deposit_amount > 0 ? $p->deposit_amount : 500000);
                                    $priceTag = $priceMonthly > 0
                                        ? 'Rp ' . number_format($priceMonthly, 0, ',', '.') . '/bln'
                                        : ($priceDaily > 0 ? 'Rp ' . number_format($priceDaily, 0, ',', '.') . '/hari' : '');
                                    $roomBaseLabel = "Kamar {$r->room_number} • {$r->roomType->name} (Lt {$r->floor})" . ($priceTag ? " — {$priceTag}" : '');
                                @endphp
                                <option value="{{ $r->id }}"
                                        data-label="{{ $roomBaseLabel }}"
                                        data-daily="{{ $priceDaily }}"
                                        data-monthly="{{ $priceMonthly }}"
                                        data-yearly="{{ $priceYearly }}"
                                        data-deposit="{{ $propDeposit }}">
                                    {{ $roomBaseLabel }}
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <div id="drawerRoomAvailabilityNote" class="form-text text-warning d-none" style="font-size: 0.74rem;"></div>
            </div>

            <div class="mb-3">
                <label for="drawer_rental_type" class="form-label small fw-semibold text-muted">Model Sewa <span class="text-danger">*</span></label>
                <select name="rental_type" id="drawer_rental_type" class="form-select form-select-sm" required>
                    <option value="monthly">Bulanan (Kos)</option>
                    <option value="daily">Harian (Guesthouse)</option>
                    <option value="weekly">Mingguan</option>
                    <option value="yearly">Tahunan</option>
                </select>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-6">
                    <label for="drawer_start_date" class="form-label small fw-semibold text-muted">Tanggal Masuk <span class="text-danger">*</span></label>
                    <input type="date" name="start_date" id="drawer_start_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" min="{{ date('Y-m-d') }}" required>
                </div>
                <div class="col-6">
                    <label for="drawer_end_date" class="form-label small fw-semibold text-muted">Tanggal Keluar <span class="text-danger">*</span></label>
                    <input type="date" name="end_date" id="drawer_end_date" class="form-control form-control-sm" value="{{ date('Y-m-d', strtotime('+1 month')) }}" min="{{ date('Y-m-d') }}" required>
                </div>
            </div>

            <!-- Ringkasan Estimasi Harga -->
            <div id="drawerPriceSummary" class="p-3 rounded-3 border mb-3 d-none" style="background-color: var(--sk-surface-subtle);">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold small"><i class="bi bi-tag-fill text-primary-teal me-1"></i> Rincian Harga Pemesanan</span>
                    <span class="badge bg-body-secondary text-body" id="drawerPriceDuration">-</span>
                </div>
                <div class="d-flex justify-content-between small mb-1">
                    <span class="text-muted">Biaya Sewa</span>
                    <span class="fw-semibold" id="drawerPriceRent">Rp 0</span>
                </div>
                <div class="d-flex justify-content-between align-items-center small mb-1" id="drawerPriceDepositRow">
                    <div class="form-check form-switch m-0 d-flex align-items-center gap-2">
                        <input class="form-check-input mt-0" type="checkbox" name="use_deposit" id="drawerUseDeposit" value="1" checked onchange="updateDrawerPriceSummary()">
                        <label class="form-check-label text-muted" for="drawerUseDeposit" style="cursor: pointer;">Gunakan Uang Jaminan (Deposit)</label>
                    </div>
                    <span class="fw-semibold" id="drawerPriceDeposit">Rp 0</span>
                </div>
                <div class="d-flex justify-content-between align-items-center pt-2 mt-2 border-top">
                    <span class="fw-bold small">Total Tagihan</span>
                    <span class="fw-bold fs-6 text-primary-teal" id="drawerPriceTotal">Rp 0</span>
                </div>
                <div class="d-flex justify-content-between small mt-1 d-none" id="drawerPriceRemainingRow">
                    <span class="text-muted">Sisa Pelunasan Setelah DP</span>
                    <span class="fw-bold text-danger" id="drawerPriceRemaining">Rp 0</span>
                </div>
            </div>

            <hr class="my-3">

            <!-- Pembayaran DP (Uang Muka) -->
            <div class="p-3 rounded-3 border mb-3" style="background-color: var(--sk-surface-subtle);">
                <div class="fw-bold small mb-2">
                    <i class="bi bi-wallet2 text-primary-teal me-1"></i> Pembayaran DP (Uang Muka)
                </div>
                <div class="btn-group w-100 mb-2" role="group">
                    <input type="radio" class="btn-check" name="dp_option" id="dpNone" value="none" checked onchange="toggleDpFields()">
                    <label class="btn btn-outline-secondary btn-sm" for="dpNone">Bayar Nanti</label>

                    <input type="radio" class="btn-check" name="dp_option" id="dpPartial" value="dp" onchange="toggleDpFields()">
                    <label class="btn btn-outline-primary btn-sm" for="dpPartial">Bayar DP</label>

                    <input type="radio" class="btn-check" name="dp_option" id="dpFull" value="full" onchange="toggleDpFields()">
                    <label class="btn btn-outline-success btn-sm" for="dpFull">Lunas</label>
                </div>

                <div id="dpInputFields" style="display: none;">
                    <div class="mb-2" id="dpAmountGroup">
                        <label for="drawer_dp_amount_display" class="form-label small fw-semibold text-muted mb-1">Nominal DP (Rp) <span class="text-danger">*</span></label>
                        <input type="text" inputmode="numeric" id="drawer_dp_amount_display" class="form-control form-control-sm" placeholder="Contoh: 500.000" autocomplete="off">
                        <input type="hidden" name="down_payment_amount" id="drawer_dp_amount" value="">
                        <div class="form-text" style="font-size: 0.72rem;">Sisa pembayaran akan otomatis masuk ke menu <strong>Pelunasan</strong>.</div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label for="drawer_dp_method" class="form-label small fw-semibold text-muted mb-1">Metode Bayar</label>
                            <select name="dp_payment_method" id="drawer_dp_method" class="form-select form-select-sm">
                                <option value="cash">Tunai (Cash)</option>
                                <option value="manual_transfer">Transfer Bank</option>
                                <option value="qris">QRIS</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="drawer_dp_sender" class="form-label small fw-semibold text-muted mb-0">Atas Nama</label>
                                <div class="form-check form-check-inline m-0">
                                    <input class="form-check-input" type="checkbox" id="drawerSameAsBooker" checked onchange="syncDrawerSenderName()">
                                    <label class="form-check-label text-primary-teal" for="drawerSameAsBooker" style="font-size: 0.7rem; cursor: pointer;">Samakan pemesan</label>
                                </div>
                            </div>
                            <input type="text" name="dp_sender_name" id="drawer_dp_sender" class="form-control form-control-sm" placeholder="Nama pengirim" readonly>
                        </div>
                    </div>
                    <div class="mb-0">
                        <label for="drawer_dp_proof" class="form-label small fw-semibold text-muted mb-1">Foto Bukti Pembayaran (Opsional)</label>
                        <input type="file" name="dp_proof_photo" id="drawer_dp_proof" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <label for="drawer_notes" class="form-label small fw-semibold text-muted">Catatan Operasional (Opsional)</label>
                <textarea name="notes" id="drawer_notes" rows="2" class="form-control form-control-sm" placeholder="Catatan internal..."></textarea>
            </div>
        </div>

        <div class="offcanvas-footer flex-shrink-0 border-top p-3 d-flex justify-content-end gap-2" style="background-color: var(--sk-surface);">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="offcanvas">Batal</button>
            <button type="submit" class="btn btn-sm btn-teal px-3">
                <i class="bi bi-check-lg me-1"></i> Simpan Pemesanan
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    function toggleCustomerType() {
        var isTenant = document.getElementById('typeTenant').checked;
        document.getElementById('tenantFields').style.display = isTenant ? 'block' : 'none';
        document.getElementById('guestFields').style.display = isTenant ? 'none' : 'block';

        if (isTenant) {
            document.getElementById('drawer_guest_name').removeAttribute('required');
            document.getElementById('drawer_guest_phone').removeAttribute('required');
            document.getElementById('drawer_guest_email').removeAttribute('required');
            document.getElementById('drawer_user_id').setAttribute('required', 'required');
        } else {
            document.getElementById('drawer_guest_name').setAttribute('required', 'required');
            document.getElementById('drawer_guest_phone').setAttribute('required', 'required');
            document.getElementById('drawer_guest_email').setAttribute('required', 'required');
            document.getElementById('drawer_user_id').removeAttribute('required');
        }
        syncDrawerSenderName();
    }

    function formatRibuan(rawValue) {
        var digits = String(rawValue || '').replace(/\D/g, '');
        if (!digits) return '';
        return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function toggleDpFields() {
        var isDp = document.getElementById('dpPartial').checked;
        var isFull = document.getElementById('dpFull').checked;
        var wrap = document.getElementById('dpInputFields');
        var amountGroup = document.getElementById('dpAmountGroup');
        var displayInput = document.getElementById('drawer_dp_amount_display');

        wrap.style.display = (isDp || isFull) ? 'block' : 'none';
        amountGroup.style.display = isDp ? 'block' : 'none';
        if (isDp) {
            displayInput.setAttribute('required', 'required');
        } else {
            displayInput.removeAttribute('required');
        }
        syncDrawerSenderName();
        updateDrawerPriceSummary();
    }

    function addMonthsClamped(dateObj, monthsToAdd) {
        var d = new Date(dateObj.getTime());
        var origDay = d.getDate();
        d.setDate(1);
        d.setMonth(d.getMonth() + monthsToAdd);
        var maxDay = new Date(d.getFullYear(), d.getMonth() + 1, 0).getDate();
        d.setDate(Math.min(origDay, maxDay));
        return d;
    }

    function formatIsoDate(dateObj) {
        var y = dateObj.getFullYear();
        var m = String(dateObj.getMonth() + 1).padStart(2, '0');
        var d = String(dateObj.getDate()).padStart(2, '0');
        return y + '-' + m + '-' + d;
    }

    function autoAdjustEndDateByRentalType() {
        var startEl = document.getElementById('drawer_start_date');
        var endEl = document.getElementById('drawer_end_date');
        var rentalSelect = document.getElementById('drawer_rental_type');
        if (!startEl || !endEl || !rentalSelect || !startEl.value) return;

        var sDate = new Date(startEl.value + 'T00:00:00');
        var rentalType = rentalSelect.value || 'monthly';
        var nextEnd;

        if (rentalType === 'daily') {
            nextEnd = new Date(sDate.getTime() + 86400000);
        } else if (rentalType === 'weekly') {
            nextEnd = new Date(sDate.getTime() + 7 * 86400000);
        } else if (rentalType === 'yearly') {
            nextEnd = addMonthsClamped(sDate, 12);
        } else {
            // Bulanan: otomatis 1 bulan kalender (mis. 14 Des -> 14 Jan = 1 bulan / 30 hari)
            nextEnd = addMonthsClamped(sDate, 1);
        }

        endEl.value = formatIsoDate(nextEnd);
    }

    function calculateCalendarMonths(sDate, eDate) {
        if (!sDate || !eDate || eDate <= sDate) return 1;
        var fullMonths = 0;
        while (addMonthsClamped(sDate, fullMonths + 1) <= eDate) {
            fullMonths++;
            if (fullMonths > 120) break;
        }
        var extra = eDate > addMonthsClamped(sDate, fullMonths);
        return Math.max(1, fullMonths + (extra ? 1 : 0));
    }

    function updateDrawerPriceSummary() {
        var box = document.getElementById('drawerPriceSummary');
        var roomSelect = document.getElementById('drawer_room_id');
        var rentalSelect = document.getElementById('drawer_rental_type');
        var startEl = document.getElementById('drawer_start_date');
        var endEl = document.getElementById('drawer_end_date');
        if (!box || !roomSelect || !rentalSelect || !startEl || !endEl) return;

        var opt = roomSelect.options[roomSelect.selectedIndex];
        if (!opt || !opt.value) {
            box.classList.add('d-none');
            return;
        }

        var daily = parseFloat(opt.getAttribute('data-daily') || '0');
        var monthly = parseFloat(opt.getAttribute('data-monthly') || '0');
        var yearly = parseFloat(opt.getAttribute('data-yearly') || '0');
        var propDeposit = parseFloat(opt.getAttribute('data-deposit') || '500000');
        var rentalType = rentalSelect.value || 'monthly';

        var sDate = startEl.value ? new Date(startEl.value + 'T00:00:00') : null;
        var eDate = endEl.value ? new Date(endEl.value + 'T00:00:00') : null;
        var days = (sDate && eDate && eDate > sDate) ? Math.max(1, Math.round((eDate - sDate) / 86400000)) : 30;

        var rent = 0;
        var durationLabel = days + ' hari';
        var isShortTerm = (rentalType === 'daily' || rentalType === 'weekly');

        if (rentalType === 'daily') {
            var dRate = daily > 0 ? daily : Math.round(monthly / 30);
            rent = dRate * days;
            durationLabel = days + ' malam';
        } else if (rentalType === 'weekly') {
            var weeks = Math.max(1, Math.ceil(days / 7));
            var wRate = daily > 0 ? (daily * 6.5) : (monthly / 4);
            rent = Math.round(wRate * weeks);
            durationLabel = weeks + ' minggu';
        } else if (rentalType === 'yearly' && yearly > 0) {
            var totalMonths = calculateCalendarMonths(sDate, eDate);
            var years = Math.max(1, Math.ceil(totalMonths / 12));
            rent = yearly * years;
            durationLabel = years + ' tahun';
        } else {
            var months = calculateCalendarMonths(sDate, eDate);
            rent = monthly * months;
            durationLabel = months + ' bulan (' + (months * 30) + ' hari)';
        }

        var useDepositEl = document.getElementById('drawerUseDeposit');
        var depositRowEl = document.getElementById('drawerPriceDepositRow');
        var useDeposit = useDepositEl ? useDepositEl.checked : true;
        var deposit = (!isShortTerm && useDeposit) ? propDeposit : 0;
        var total = Math.round(rent + deposit);

        document.getElementById('drawerPriceDuration').textContent = durationLabel;
        document.getElementById('drawerPriceRent').textContent = 'Rp ' + formatRibuan(Math.round(rent));
        if (depositRowEl) {
            depositRowEl.style.display = isShortTerm ? 'none' : 'flex';
        }
        document.getElementById('drawerPriceDeposit').textContent = deposit > 0 ? ('Rp ' + formatRibuan(Math.round(deposit))) : 'Tanpa Deposit (Rp 0)';
        document.getElementById('drawerPriceTotal').textContent = 'Rp ' + formatRibuan(total);

        var isDp = document.getElementById('dpPartial') && document.getElementById('dpPartial').checked;
        var dpVal = parseInt((document.getElementById('drawer_dp_amount') || {}).value || '0', 10) || 0;
        var remRow = document.getElementById('drawerPriceRemainingRow');
        if (isDp && dpVal > 0 && remRow) {
            var rem = Math.max(0, total - dpVal);
            document.getElementById('drawerPriceRemaining').textContent = 'Rp ' + formatRibuan(rem);
            remRow.classList.remove('d-none');
        } else if (remRow) {
            remRow.classList.add('d-none');
        }

        box.classList.remove('d-none');
    }

    function getCurrentBookerName() {
        var isTenant = document.getElementById('typeTenant').checked;
        if (isTenant) {
            var sel = document.getElementById('drawer_user_id');
            var opt = sel && sel.options[sel.selectedIndex];
            return (opt && opt.getAttribute('data-name')) ? opt.getAttribute('data-name') : '';
        }
        var guestInput = document.getElementById('drawer_guest_name');
        return guestInput ? guestInput.value.trim() : '';
    }

    function syncDrawerSenderName() {
        var cb = document.getElementById('drawerSameAsBooker');
        var sender = document.getElementById('drawer_dp_sender');
        if (!cb || !sender) return;

        if (cb.checked) {
            sender.value = getCurrentBookerName();
            sender.setAttribute('readonly', 'readonly');
        } else {
            sender.removeAttribute('readonly');
        }
    }

    const OCCUPIED_ROOM_RANGES = @json($occupiedRanges ?? []);

    function refreshAvailableRoomsByDates() {
        var startEl = document.getElementById('drawer_start_date');
        var endEl = document.getElementById('drawer_end_date');
        var roomSelect = document.getElementById('drawer_room_id');
        var noteEl = document.getElementById('drawerRoomAvailabilityNote');
        if (!startEl || !endEl || !roomSelect) return;

        var startDate = startEl.value;
        var endDate = endEl.value;
        var blockedCount = 0;
        var clearedSelection = false;

        Array.from(roomSelect.options).forEach(function (opt) {
            if (!opt.value) return;
            var baseLabel = opt.getAttribute('data-label') || opt.textContent;
            var ranges = OCCUPIED_ROOM_RANGES[opt.value] || [];
            var conflict = null;

            if (startDate && endDate && endDate > startDate) {
                for (var i = 0; i < ranges.length; i++) {
                    var r = ranges[i];
                    if (startDate < r.end && endDate > r.start) {
                        conflict = r;
                        break;
                    }
                }
            }

            if (conflict) {
                opt.disabled = true;
                opt.textContent = baseLabel + ' — [' + conflict.label + ': ' + conflict.start_fmt + ' s/d ' + conflict.end_fmt + ']';
                blockedCount++;
                if (opt.selected) {
                    roomSelect.value = '';
                    clearedSelection = true;
                }
            } else {
                opt.disabled = false;
                opt.textContent = baseLabel;
            }
        });

        if (noteEl) {
            if (clearedSelection) {
                noteEl.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1"></i>Kamar yang sebelumnya dipilih tidak tersedia pada tanggal tersebut karena sudah Check-In / Ter-DP. Silakan pilih kamar lain atau ubah tanggal.';
                noteEl.classList.remove('d-none');
            } else if (blockedCount > 0) {
                noteEl.innerHTML = '<i class="bi bi-info-circle me-1"></i>' + blockedCount + ' kamar dinonaktifkan karena sudah Check-In / Ter-DP pada rentang tanggal yang dipilih.';
                noteEl.classList.remove('d-none');
            } else {
                noteEl.classList.add('d-none');
            }
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        var dpDisplay = document.getElementById('drawer_dp_amount_display');
        var dpHidden = document.getElementById('drawer_dp_amount');
        if (dpDisplay && dpHidden) {
            dpDisplay.addEventListener('input', function () {
                var digits = this.value.replace(/\D/g, '');
                dpHidden.value = digits;
                this.value = formatRibuan(digits);
                updateDrawerPriceSummary();
            });
        }

        var guestInput = document.getElementById('drawer_guest_name');
        if (guestInput) {
            guestInput.addEventListener('input', syncDrawerSenderName);
        }
        var tenantSelect = document.getElementById('drawer_user_id');
        if (tenantSelect) {
            tenantSelect.addEventListener('change', syncDrawerSenderName);
        }

        var roomSelectEl = document.getElementById('drawer_room_id');
        var rentalTypeEl = document.getElementById('drawer_rental_type');
        var startDateEl = document.getElementById('drawer_start_date');
        var endDateEl = document.getElementById('drawer_end_date');
        if (roomSelectEl) roomSelectEl.addEventListener('change', updateDrawerPriceSummary);
        if (rentalTypeEl) rentalTypeEl.addEventListener('change', function () {
            autoAdjustEndDateByRentalType();
            refreshAvailableRoomsByDates();
            updateDrawerPriceSummary();
        });
        if (startDateEl) startDateEl.addEventListener('change', function () {
            autoAdjustEndDateByRentalType();
            refreshAvailableRoomsByDates();
            updateDrawerPriceSummary();
        });
        if (endDateEl) endDateEl.addEventListener('change', function () {
            refreshAvailableRoomsByDates();
            updateDrawerPriceSummary();
        });

        var drawerEl = document.getElementById('createBookingDrawer');
        if (drawerEl) {
            drawerEl.addEventListener('shown.bs.offcanvas', function () {
                refreshAvailableRoomsByDates();
                updateDrawerPriceSummary();
            });
        }

        syncDrawerSenderName();
        refreshAvailableRoomsByDates();
        updateDrawerPriceSummary();
    });
</script>
@endpush
