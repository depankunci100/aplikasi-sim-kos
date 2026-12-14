@extends('layouts.app')

@section('title', 'Pelunasan DP & Sisa Tagihan — SewaHunian')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Menu Pelunasan DP & Sisa Tagihan</h3>
        <p class="text-muted small mb-0">Kelola pelunasan kamar yang sudah membayar DP (Uang Muka) maupun tagihan pemesanan yang belum lunas.</p>
    </div>
    <a href="{{ route('dashboard.bookings.index') }}" class="btn btn-sm btn-outline-secondary rounded-3">
        <i class="bi bi-calendar-check me-1"></i> Daftar Pemesanan
    </a>
</div>

{{-- KPI Cards --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card sk-stat-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Perlu Pelunasan (DP)</div>
                    <h3 class="fw-bold my-1 text-primary-teal">{{ $counts['dp'] }}</h3>
                    <div class="small text-muted">Sudah bayar DP, sisa belum lunas</div>
                </div>
                <span class="sk-stat-icon bg-teal-subtle"><i class="bi bi-hourglass-split"></i></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card sk-stat-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Total DP Masuk</div>
                    <h4 class="fw-bold my-1 text-success">Rp {{ number_format($kpis['total_dp_masuk'], 0, ',', '.') }}</h4>
                    <div class="small text-muted">Pada tagihan yang berjalan</div>
                </div>
                <span class="sk-stat-icon bg-success-subtle text-success"><i class="bi bi-wallet2"></i></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card sk-stat-card p-3 h-100 {{ $kpis['total_sisa_pelunasan'] > 0 ? 'border-warning' : '' }}">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Total Sisa Pelunasan</div>
                    <h4 class="fw-bold my-1 text-warning">Rp {{ number_format($kpis['total_sisa_pelunasan'], 0, ',', '.') }}</h4>
                    <div class="small text-muted">{{ $counts['outstanding'] }} tagihan belum lunas</div>
                </div>
                <span class="sk-stat-icon bg-warning-subtle text-warning"><i class="bi bi-cash-coin"></i></span>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card sk-stat-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Sudah Lunas</div>
                    <h3 class="fw-bold my-1 text-success">{{ $counts['paid'] }}</h3>
                    <div class="small text-muted">Tagihan booking lunas 100%</div>
                </div>
                <span class="sk-stat-icon bg-success-subtle text-success"><i class="bi bi-patch-check-fill"></i></span>
            </div>
        </div>
    </div>
</div>

{{-- Filter Tabs --}}
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('dashboard.pelunasan.index', ['status' => 'outstanding']) }}" class="btn btn-sm rounded-pill {{ $statusFilter === 'outstanding' ? 'btn-primary-teal fw-bold' : 'btn-outline-secondary' }}">
            Belum Lunas <span class="badge bg-dark bg-opacity-25 ms-1">{{ $counts['outstanding'] }}</span>
        </a>
        <a href="{{ route('dashboard.pelunasan.index', ['status' => 'dp']) }}" class="btn btn-sm rounded-pill {{ $statusFilter === 'dp' ? 'btn-warning fw-bold' : 'btn-outline-secondary' }}">
            Sudah DP (Cicilan) <span class="badge bg-dark bg-opacity-25 ms-1">{{ $counts['dp'] }}</span>
        </a>
        <a href="{{ route('dashboard.pelunasan.index', ['status' => 'unpaid']) }}" class="btn btn-sm rounded-pill {{ $statusFilter === 'unpaid' ? 'btn-danger fw-bold' : 'btn-outline-secondary' }}">
            Belum Bayar <span class="badge bg-dark bg-opacity-25 ms-1">{{ $counts['unpaid'] }}</span>
        </a>
        <a href="{{ route('dashboard.pelunasan.index', ['status' => 'paid']) }}" class="btn btn-sm rounded-pill {{ $statusFilter === 'paid' ? 'btn-success fw-bold' : 'btn-outline-secondary' }}">
            Lunas <span class="badge bg-dark bg-opacity-25 ms-1">{{ $counts['paid'] }}</span>
        </a>
        <a href="{{ route('dashboard.pelunasan.index', ['status' => 'all']) }}" class="btn btn-sm rounded-pill {{ $statusFilter === 'all' ? 'btn-secondary fw-bold' : 'btn-outline-secondary' }}">
            Semua
        </a>
    </div>

    <form method="GET" action="{{ route('dashboard.pelunasan.index') }}" class="d-flex gap-2" style="max-width: 340px;">
        <input type="hidden" name="status" value="{{ $statusFilter }}">
        <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Cari booking, invoice, nama, kamar...">
        <button type="submit" class="btn btn-sm btn-primary-teal">Cari</button>
    </form>
</div>

{{-- Table --}}
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Booking & Invoice</th>
                    <th>Penghuni & Kamar</th>
                    <th>Total Tagihan</th>
                    <th>Terbayar (DP)</th>
                    <th>Sisa Pelunasan</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoices as $inv)
                    @php
                        $total = (float) $inv->total_amount;
                        $paid = (float) $inv->paid_amount;
                        $remaining = $inv->remaining_balance;
                        $pct = $total > 0 ? min(100, round(($paid / $total) * 100)) : 0;
                        $isPaid = $inv->isPaid();
                    @endphp
                    <tr>
                        <td>
                            <a href="{{ route('dashboard.bookings.show', $inv->booking_id) }}" class="fw-bold text-primary-teal text-decoration-none">
                                {{ $inv->booking?->booking_code ?? '-' }}
                            </a>
                            <div class="small text-muted">{{ $inv->invoice_number }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $inv->booking?->customer_name ?? $inv->user?->name ?? 'Tamu' }}</div>
                            <div class="small text-muted">
                                {{ $inv->property?->name ?? '-' }} • Kamar {{ $inv->booking?->room?->room_number ?? '-' }}
                            </div>
                        </td>
                        <td class="fw-semibold">Rp {{ number_format($total, 0, ',', '.') }}</td>
                        <td>
                            <div class="fw-semibold text-success">Rp {{ number_format($paid, 0, ',', '.') }}</div>
                            <div class="progress mt-1" style="height: 5px; width: 90px;">
                                <div class="progress-bar {{ $isPaid ? 'bg-success' : 'bg-primary-teal' }}" style="width: {{ $pct }}%;"></div>
                            </div>
                            <small class="text-muted" style="font-size: 0.7rem;">{{ $pct }}% terbayar</small>
                        </td>
                        <td>
                            @if($remaining > 0)
                                <span class="fw-bold text-danger">Rp {{ number_format($remaining, 0, ',', '.') }}</span>
                            @else
                                <span class="fw-bold text-success">Rp 0</span>
                            @endif
                        </td>
                        <td>
                            @if($isPaid)
                                <span class="badge text-bg-success rounded-pill">Lunas</span>
                            @elseif($paid > 0)
                                <span class="badge text-bg-warning rounded-pill">DP / Sebagian</span>
                            @else
                                <span class="badge text-bg-danger rounded-pill">Belum Bayar</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                @if(!$isPaid)
                                    <button type="button" class="btn btn-sm btn-success rounded-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#pelunasanModal{{ $inv->id }}">
                                        <i class="bi bi-cash-coin me-1"></i> Lunasi
                                    </button>
                                @endif
                                <a href="{{ route('dashboard.invoices.show', $inv->id) }}" class="btn btn-sm btn-outline-secondary rounded-3" title="Detail Invoice">
                                    <i class="bi bi-receipt"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-5">
                            <i class="bi bi-check2-circle fs-1 d-block mb-2 text-success"></i>
                            Tidak ada tagihan yang perlu dilunasi pada kategori ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($invoices->hasPages())
        <div class="card-footer">{{ $invoices->links() }}</div>
    @endif
</div>

{{-- Modals Proses Pelunasan --}}
@foreach($invoices as $inv)
    @if(!$inv->isPaid())
        @php
            $remaining = $inv->remaining_balance;
        @endphp
        <div class="modal fade" id="pelunasanModal{{ $inv->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="modal-header text-white border-0 py-3 px-4" style="background: linear-gradient(135deg, #102B5C 0%, #1769D2 100%);">
                        <div>
                            <div class="small text-white-50">{{ $inv->booking?->booking_code }} • {{ $inv->invoice_number }}</div>
                            <h5 class="modal-title fw-bold text-white mb-0">
                                <i class="bi bi-cash-coin me-2" style="color: #FF8500;"></i>Proses Pelunasan Kamar
                            </h5>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <form action="{{ route('dashboard.pelunasan.pay', $inv->id) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="modal-body p-4 text-start" style="background-color: var(--sk-surface-subtle);">
                            {{-- Ringkasan Tagihan --}}
                            <div class="p-3 rounded-3 border mb-3" style="background-color: var(--sk-surface);">
                                <div class="fw-bold mb-1">{{ $inv->booking?->customer_name ?? $inv->user?->name ?? 'Tamu' }}</div>
                                <div class="small text-muted mb-2">{{ $inv->property?->name }} • Kamar {{ $inv->booking?->room?->room_number ?? '-' }}</div>
                                <div class="row g-2 text-center pt-2 border-top">
                                    <div class="col-4">
                                        <div class="small text-muted" style="font-size: 0.72rem;">Total Tagihan</div>
                                        <div class="fw-bold small">Rp {{ number_format((float) $inv->total_amount, 0, ',', '.') }}</div>
                                    </div>
                                    <div class="col-4">
                                        <div class="small text-muted" style="font-size: 0.72rem;">Sudah Bayar (DP)</div>
                                        <div class="fw-bold small text-success">Rp {{ number_format((float) $inv->paid_amount, 0, ',', '.') }}</div>
                                    </div>
                                    <div class="col-4">
                                        <div class="small text-muted" style="font-size: 0.72rem;">Sisa Pelunasan</div>
                                        <div class="fw-bold small text-danger">Rp {{ number_format($remaining, 0, ',', '.') }}</div>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label small fw-semibold mb-0">Nominal Pembayaran (Rp) <span class="text-danger">*</span></label>
                                    <button type="button" class="btn btn-xs btn-link text-primary-teal p-0 small text-decoration-none"
                                            onclick="setPelunasanFull({{ $inv->id }}, {{ (int) round($remaining) }});">
                                        Isi Lunas Penuh
                                    </button>
                                </div>
                                <input type="text" inputmode="numeric" id="payAmountDisplay{{ $inv->id }}" class="form-control js-pelunasan-rupiah"
                                       data-target="payAmount{{ $inv->id }}"
                                       value="{{ number_format((int) round($remaining), 0, ',', '.') }}" autocomplete="off" required>
                                <input type="hidden" name="amount" id="payAmount{{ $inv->id }}" value="{{ (int) round($remaining) }}">
                                <div class="form-text small">Default terisi sisa pelunasan penuh; Anda juga bisa mengisi nominal sebagian (cicilan).</div>
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label class="form-label small fw-semibold mb-1">Metode Pembayaran <span class="text-danger">*</span></label>
                                    <select name="payment_method" class="form-select form-select-sm" required>
                                        <option value="cash">Tunai (Cash)</option>
                                        <option value="manual_transfer">Transfer Bank</option>
                                        <option value="qris">QRIS</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    @php $bookerName = $inv->booking?->customer_name ?? $inv->user?->name ?? ''; @endphp
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label class="form-label small fw-semibold mb-0">Atas Nama</label>
                                        <div class="form-check form-check-inline m-0">
                                            <input class="form-check-input" type="checkbox" id="pelSameAsBooker{{ $inv->id }}" checked
                                                   onchange="togglePelunasanSender({{ $inv->id }}, @js($bookerName))">
                                            <label class="form-check-label text-primary-teal" for="pelSameAsBooker{{ $inv->id }}" style="font-size: 0.7rem; cursor: pointer;">Samakan pemesan</label>
                                        </div>
                                    </div>
                                    <input type="text" name="sender_name" id="pelSender{{ $inv->id }}" class="form-control form-control-sm" value="{{ $bookerName }}" placeholder="Nama pengirim" readonly>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold mb-1">Foto Bukti Pelunasan (Opsional)</label>
                                <input type="file" name="proof_photo" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                            </div>

                            <div class="mb-0">
                                <label class="form-label small fw-semibold mb-1">Catatan (Opsional)</label>
                                <input type="text" name="notes" class="form-control form-control-sm" placeholder="Contoh: Pelunasan sisa sewa kamar saat check-in">
                            </div>
                        </div>

                        <div class="modal-footer border-top py-3 px-4 d-flex justify-content-between" style="background-color: var(--sk-surface);">
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-sm btn-success rounded-3 px-3 fw-semibold">
                                <i class="bi bi-check-circle-fill me-1"></i> Simpan Pelunasan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endforeach
@endsection

@push('scripts')
<script>
    function formatPelunasanRibuan(rawValue) {
        var digits = String(rawValue || '').replace(/\D/g, '');
        if (!digits) return '';
        return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function setPelunasanFull(invId, amount) {
        var displayEl = document.getElementById('payAmountDisplay' + invId);
        var hiddenEl = document.getElementById('payAmount' + invId);
        if (hiddenEl) hiddenEl.value = amount;
        if (displayEl) displayEl.value = formatPelunasanRibuan(amount);
    }

    function togglePelunasanSender(invId, bookerName) {
        var cb = document.getElementById('pelSameAsBooker' + invId);
        var input = document.getElementById('pelSender' + invId);
        if (!cb || !input) return;

        if (cb.checked) {
            input.value = bookerName || '';
            input.setAttribute('readonly', 'readonly');
        } else {
            input.removeAttribute('readonly');
            input.focus();
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.js-pelunasan-rupiah').forEach(function (el) {
            el.addEventListener('input', function () {
                var digits = this.value.replace(/\D/g, '');
                var target = document.getElementById(this.getAttribute('data-target'));
                if (target) target.value = digits;
                this.value = formatPelunasanRibuan(digits);
            });
        });
    });
</script>
@endpush
