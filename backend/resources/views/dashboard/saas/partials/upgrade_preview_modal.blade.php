@php
    $ownerProps = $req->user?->ownedProperties ?? collect();
    $ownerPropsCount = $ownerProps->count();
    $ownerRoomsCount = $ownerProps->sum('rooms_count');
    $currentPlan = $req->currentPlan;
    $requestedPlan = $req->requestedPlan;
    $estimatedEnd = match($req->billing_cycle) {
        'yearly' => now()->addYear()->format('d M Y'),
        'semiannual' => now()->addMonths(6)->format('d M Y'),
        default => now()->addMonth()->format('d M Y'),
    };

    $statusBadgeClass = match($req->status) {
        'approved' => 'text-bg-success',
        'rejected' => 'text-bg-danger',
        default => 'text-bg-warning',
    };
    $statusLabel = match($req->status) {
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
        default => 'Menunggu Verifikasi',
    };
@endphp

<div class="modal fade" id="previewUpgradeModal{{ $req->id }}" tabindex="-1" aria-labelledby="previewUpgradeLabel{{ $req->id }}" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            {{-- Header --}}
            <div class="modal-header text-white border-0 py-3 px-4" style="background: linear-gradient(135deg, #102B5C 0%, #1769D2 100%);">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="badge {{ $statusBadgeClass }} rounded-pill">{{ $statusLabel }}</span>
                        <span class="small text-white-50">ID Pengajuan #{{ $req->id }}</span>
                    </div>
                    <h5 class="modal-title fw-bold text-white mb-0" id="previewUpgradeLabel{{ $req->id }}">
                        <i class="bi bi-rocket-takeoff-fill me-2" style="color: #FF8500;"></i>Preview Pengajuan Upgrade SaaS
                    </h5>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            {{-- Body --}}
            <div class="modal-body p-4 text-start" style="background-color: var(--sk-surface-subtle);">
                {{-- Owner Profile & Usage --}}
                <div class="p-3 rounded-3 border mb-3" style="background-color: var(--sk-surface);">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <div class="small text-muted text-uppercase fw-bold">
                            <i class="bi bi-person-badge me-1 text-primary-teal"></i> Informasi Pemilik (Owner)
                        </div>
                        <span class="badge bg-body-secondary text-body rounded-pill">
                            Diajukan: {{ $req->created_at?->format('d M Y H:i') }}
                        </span>
                    </div>
                    <div class="row g-3 align-items-center">
                        <div class="col-md-7">
                            <div class="fw-bold fs-6">{{ $req->user?->name ?? '-' }}</div>
                            <div class="small text-muted">
                                <i class="bi bi-envelope me-1"></i>{{ $req->user?->email ?? '-' }}
                                @if($req->user?->phone)
                                    <span class="mx-1">•</span>
                                    <i class="bi bi-telephone me-1"></i>{{ $req->user->phone }}
                                @endif
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="d-flex gap-2 justify-content-md-end">
                                <div class="px-3 py-2 rounded-3 border text-center" style="background-color: var(--sk-surface-subtle);">
                                    <div class="small text-muted" style="font-size: 0.7rem;">Properti</div>
                                    <div class="fw-bold">{{ $ownerPropsCount }}</div>
                                </div>
                                <div class="px-3 py-2 rounded-3 border text-center" style="background-color: var(--sk-surface-subtle);">
                                    <div class="small text-muted" style="font-size: 0.7rem;">Total Kamar</div>
                                    <div class="fw-bold">{{ $ownerRoomsCount }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Plan Comparison (Before -> After) --}}
                <div class="row g-3 mb-3">
                    <div class="col-md-5">
                        <div class="p-3 rounded-3 border h-100" style="background-color: var(--sk-surface);">
                            <div class="small text-muted text-uppercase fw-semibold mb-2">Paket Saat Ini</div>
                            <span class="sk-badge-free mb-2">{{ $currentPlan?->name ?? 'Free' }}</span>
                            <ul class="list-unstyled small text-muted mb-0 mt-2 d-grid gap-1">
                                <li><i class="bi bi-building me-1"></i> Maks. Properti: <strong>{{ $currentPlan?->max_properties ?? 'Unlimited' }}</strong></li>
                                <li><i class="bi bi-door-open me-1"></i> Maks. Kamar: <strong>{{ $currentPlan?->max_rooms ?? 'Unlimited' }}</strong></li>
                                <li><i class="bi bi-graph-up me-1"></i> Laporan Keuangan: <strong>{{ $currentPlan?->can_access_financial_reports ? 'Aktif' : 'Terkunci' }}</strong></li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-md-2 d-flex align-items-center justify-content-center">
                        <div class="rounded-circle d-inline-flex align-items-center justify-content-center text-white shadow-sm" style="width: 40px; height: 40px; background: linear-gradient(135deg, #1769D2, #FF8500);">
                            <i class="bi bi-arrow-right fs-5"></i>
                        </div>
                    </div>
                    <div class="col-md-5">
                        <div class="p-3 rounded-3 h-100" style="background-color: var(--sk-surface); border: 2px solid var(--sk-brand);">
                            <div class="small text-primary-teal text-uppercase fw-bold mb-2">Paket Tujuan (Setelah Disetujui)</div>
                            <span class="sk-badge-pro mb-2">{{ $requestedPlan?->name ?? 'Pro' }}</span>
                            <ul class="list-unstyled small mb-0 mt-2 d-grid gap-1">
                                <li><i class="bi bi-check-circle-fill text-success me-1"></i> Maks. Properti: <strong>{{ $requestedPlan?->max_properties ?? 'Unlimited' }}</strong></li>
                                <li><i class="bi bi-check-circle-fill text-success me-1"></i> Maks. Kamar: <strong>{{ $requestedPlan?->max_rooms ?? 'Unlimited' }}</strong></li>
                                <li><i class="bi bi-check-circle-fill text-success me-1"></i> Laporan Keuangan: <strong>{{ ($requestedPlan?->can_access_financial_reports ?? true) ? 'Aktif Penuh' : 'Terkunci' }}</strong></li>
                            </ul>
                        </div>
                    </div>
                </div>

                {{-- Payment & Billing Details --}}
                <div class="p-3 rounded-3 border mb-3" style="background-color: var(--sk-surface);">
                    <div class="small text-muted text-uppercase fw-bold mb-2">
                        <i class="bi bi-credit-card-2-front me-1 text-primary-teal"></i> Detail Pembayaran & Siklus Tagihan
                    </div>
                    <div class="row g-3">
                        <div class="col-sm-4">
                            <div class="small text-muted">Nominal Transfer</div>
                            <div class="fw-bold fs-5 text-primary-teal">Rp {{ number_format($req->amount, 0, ',', '.') }}</div>
                        </div>
                        <div class="col-sm-4">
                            <div class="small text-muted">Siklus Langganan</div>
                            <div class="fw-semibold">{{ $req->billingCycleLabel() }}</div>
                            @if($req->status === 'pending')
                                <div class="small text-muted" style="font-size: 0.72rem;">Aktif s/d ± {{ $estimatedEnd }}</div>
                            @endif
                        </div>
                        <div class="col-sm-4">
                            <div class="small text-muted">Referensi Pembayaran</div>
                            <div class="fw-semibold font-monospace">{{ $req->payment_reference ?: '-' }}</div>
                        </div>
                        <div class="col-12">
                            <div class="small text-muted">Catatan dari Owner</div>
                            <div class="p-2 rounded-2 border small mt-1" style="background-color: var(--sk-surface-subtle);">
                                {{ $req->payment_notes ?: 'Tidak ada catatan tambahan dari Owner.' }}
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <div class="small text-muted">Foto Bukti Pembayaran</div>
                                @if($req->payment_proof_path)
                                    <a href="{{ route('dashboard.subscription.upgrade.proof', $req) }}" target="_blank" class="btn btn-xs btn-outline-primary btn-sm py-0 px-2 small">
                                        <i class="bi bi-arrows-fullscreen me-1"></i>Buka Ukuran Penuh
                                    </a>
                                @endif
                            </div>
                            @if($req->payment_proof_path)
                                <div class="p-2 rounded-3 border text-center" style="background-color: var(--sk-surface-subtle);">
                                    <a href="{{ route('dashboard.subscription.upgrade.proof', $req) }}" target="_blank">
                                        <img src="{{ route('dashboard.subscription.upgrade.proof', $req) }}" alt="Bukti Pembayaran {{ $req->user?->name }}" class="img-fluid rounded-2" style="max-height: 280px; object-fit: contain;">
                                    </a>
                                </div>
                            @else
                                <div class="p-2 rounded-2 border small text-muted fst-italic" style="background-color: var(--sk-surface-subtle);">
                                    <i class="bi bi-image-alt me-1"></i>Owner tidak melampirkan foto bukti pembayaran.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                @if($req->status === 'pending')
                    {{-- Approval Form --}}
                    <form action="{{ route('dashboard.saas.upgrades.approve', $req) }}" method="POST" id="approveUpgradeForm{{ $req->id }}">
                        @csrf
                        <div class="p-3 rounded-3 border" style="background-color: var(--sk-surface);">
                            <label class="form-label small fw-semibold mb-1">Catatan Verifikasi Admin (Opsional)</label>
                            <input type="text" name="admin_notes" class="form-control form-control-sm" placeholder="Contoh: Pembayaran terverifikasi via mutasi bank, paket Pro langsung aktif.">
                        </div>
                    </form>

                    {{-- Collapsible Reject Form --}}
                    <div class="collapse mt-3" id="rejectUpgradeInline{{ $req->id }}">
                        <form action="{{ route('dashboard.saas.upgrades.reject', $req) }}" method="POST" class="p-3 rounded-3 border border-danger" style="background-color: var(--sk-surface);">
                            @csrf
                            <label class="form-label small fw-bold text-danger mb-1">
                                <i class="bi bi-exclamation-triangle me-1"></i>Alasan Penolakan (Wajib Diisi)
                            </label>
                            <textarea name="admin_notes" class="form-control form-control-sm mb-2" rows="2" required placeholder="Contoh: Nominal transfer tidak sesuai atau bukti transfer belum diterima."></textarea>
                            <div class="text-end">
                                <button type="submit" class="btn btn-sm btn-danger rounded-3">
                                    <i class="bi bi-x-circle me-1"></i> Konfirmasi Tolak Pengajuan
                                </button>
                            </div>
                        </form>
                    </div>
                @else
                    {{-- Review History --}}
                    <div class="p-3 rounded-3 border" style="background-color: var(--sk-surface);">
                        <div class="small text-muted text-uppercase fw-bold mb-1">Riwayat Keputusan</div>
                        <div class="small">
                            Diproses oleh <strong>{{ $req->reviewer?->name ?? 'Master Admin' }}</strong> pada {{ $req->reviewed_at?->format('d M Y H:i') ?? '-' }}.
                        </div>
                        @if($req->admin_notes)
                            <div class="small text-muted mt-1">Catatan: {{ $req->admin_notes }}</div>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Footer --}}
            <div class="modal-footer border-top py-3 px-4 d-flex justify-content-between" style="background-color: var(--sk-surface);">
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" data-bs-dismiss="modal">Tutup</button>
                @if($req->status === 'pending')
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-outline-danger rounded-3" data-bs-toggle="collapse" data-bs-target="#rejectUpgradeInline{{ $req->id }}">
                            <i class="bi bi-x-circle me-1"></i> Tolak
                        </button>
                        <button type="submit" form="approveUpgradeForm{{ $req->id }}" class="btn btn-sm btn-success rounded-3 px-3 fw-semibold">
                            <i class="bi bi-check-circle-fill me-1"></i> Setujui & Aktifkan Pro
                        </button>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
