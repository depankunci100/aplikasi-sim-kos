@php
    $roomTypes = $prop->roomTypes ?? collect();
    $minMonthly = $roomTypes->where('base_price_monthly', '>', 0)->min('base_price_monthly');
    $minDaily = $roomTypes->where('base_price_daily', '>', 0)->min('base_price_daily');
    $facilities = is_array($prop->facilities) ? $prop->facilities : [];
    $activeRooms = $prop->active_rooms_count ?? $prop->rooms_count ?? 0;
    $totalRooms = $prop->rooms_count ?? 0;

    $hasAddress = filled($prop->address) && filled($prop->city);
    $hasActiveRoom = $activeRooms > 0;
    $hasPricing = ($minMonthly > 0 || $minDaily > 0);
    $hasDetails = count($facilities) > 0 || filled($prop->rules);

    $mBadgeClass = match($prop->marketplace_status) {
        'approved' => 'text-bg-success',
        'pending' => 'text-bg-warning',
        'rejected' => 'text-bg-danger',
        default => 'text-bg-secondary',
    };
@endphp

<div class="modal fade" id="previewMarketplaceModal{{ $prop->id }}" tabindex="-1" aria-labelledby="previewMarketplaceLabel{{ $prop->id }}" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            {{-- Header --}}
            <div class="modal-header text-white border-0 py-3 px-4" style="background: linear-gradient(135deg, #102B5C 0%, #1769D2 100%);">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="badge {{ $mBadgeClass }} rounded-pill">{{ $prop->marketplaceStatusLabel() }}</span>
                        <span class="small text-white-50">{{ $prop->code }} â€¢ {{ strtoupper($prop->type ?? 'KOS') }}</span>
                    </div>
                    <h5 class="modal-title fw-bold text-white mb-0" id="previewMarketplaceLabel{{ $prop->id }}">
                        <i class="bi bi-shop-window me-2" style="color: #FF8500;"></i>Preview Tayang Marketplace
                    </h5>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            {{-- Body --}}
            <div class="modal-body p-4 text-start" style="background-color: var(--sk-surface-subtle);">
                {{-- Live Marketplace Card Simulation --}}
                <div class="p-3 rounded-4 border mb-3 shadow-sm" style="background-color: var(--sk-surface);">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="small text-muted text-uppercase fw-bold">
                            <i class="bi bi-eye-fill me-1 text-primary-teal"></i> Simulasi Tampilan di Marketplace SewaHunian
                        </span>
                        <span class="badge rounded-pill" style="background-color: rgba(255, 133, 0, 0.14); color: #FF8500; border: 1px solid rgba(255, 133, 0, 0.35);">
                            <i class="bi bi-patch-check-fill me-1"></i>Terverifikasi SewaHunian
                        </span>
                    </div>

                    <div class="p-3 rounded-3 border" style="background-color: var(--sk-surface-subtle);">
                        <div class="row g-3 align-items-center">
                            <div class="col-md-8">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="badge text-bg-primary">{{ strtoupper($prop->type ?? 'KOS') }}</span>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $activeRooms }} Kamar Aktif</span>
                                </div>
                                <h5 class="fw-bold mb-1">{{ $prop->name }}</h5>
                                <div class="small text-muted mb-2">
                                    <i class="bi bi-geo-alt-fill text-danger me-1"></i>
                                    {{ $prop->address ?: 'Alamat belum diisi' }}{{ $prop->city ? ', ' . $prop->city : '' }}{{ $prop->province ? ', ' . $prop->province : '' }}
                                </div>
                                <div class="small text-muted">
                                    <i class="bi bi-person me-1"></i>Owner: <strong>{{ $prop->owner?->name ?? '-' }}</strong>
                                    @if($prop->phone)
                                        <span class="mx-1">â€¢</span>
                                        <i class="bi bi-telephone me-1"></i>{{ $prop->phone }}
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <div class="small text-muted">Mulai dari</div>
                                @if($minMonthly > 0)
                                    <div class="fw-bold fs-5 text-primary-teal">Rp {{ number_format($minMonthly, 0, ',', '.') }}<span class="small fw-normal text-muted">/bln</span></div>
                                @elseif($minDaily > 0)
                                    <div class="fw-bold fs-5 text-primary-teal">Rp {{ number_format($minDaily, 0, ',', '.') }}<span class="small fw-normal text-muted">/hari</span></div>
                                @else
                                    <div class="fw-semibold text-warning small">Harga belum diatur</div>
                                @endif
                                @if($prop->dp_required)
                                    <div class="small text-muted mt-1">
                                        DP Wajib: {{ $prop->dp_type === 'percentage' ? ($prop->dp_percentage . '%') : ('Rp ' . number_format($prop->dp_amount, 0, ',', '.')) }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Quality Checklist --}}
                <div class="p-3 rounded-3 border mb-3" style="background-color: var(--sk-surface);">
                    <div class="small text-muted text-uppercase fw-bold mb-2">
                        <i class="bi bi-clipboard2-check me-1 text-primary-teal"></i> Checklist Kelayakan Tayang
                    </div>
                    <div class="row g-2 small">
                        <div class="col-sm-6">
                            <i class="bi {{ $hasAddress ? 'bi-check-circle-fill text-success' : 'bi-exclamation-circle-fill text-warning' }} me-1"></i>
                            Alamat & Kota lengkap
                        </div>
                        <div class="col-sm-6">
                            <i class="bi {{ $hasActiveRoom ? 'bi-check-circle-fill text-success' : 'bi-exclamation-circle-fill text-danger' }} me-1"></i>
                            Kamar aktif tersedia ({{ $activeRooms }}/{{ $totalRooms }})
                        </div>
                        <div class="col-sm-6">
                            <i class="bi {{ $hasPricing ? 'bi-check-circle-fill text-success' : 'bi-exclamation-circle-fill text-warning' }} me-1"></i>
                            Tipe kamar & tarif sudah diatur ({{ $roomTypes->count() }} tipe)
                        </div>
                        <div class="col-sm-6">
                            <i class="bi {{ $hasDetails ? 'bi-check-circle-fill text-success' : 'bi-exclamation-circle-fill text-warning' }} me-1"></i>
                            Fasilitas / aturan properti diisi
                        </div>
                    </div>
                </div>

                {{-- Room Types Summary --}}
                <div class="p-3 rounded-3 border mb-3" style="background-color: var(--sk-surface);">
                    <div class="small text-muted text-uppercase fw-bold mb-2">
                        <i class="bi bi-door-open me-1 text-primary-teal"></i> Daftar Tipe Kamar & Tarif
                    </div>
                    @if($roomTypes->isNotEmpty())
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0 small">
                                <thead>
                                    <tr>
                                        <th>Tipe Kamar</th>
                                        <th>Tarif Bulanan</th>
                                        <th>Tarif Harian</th>
                                        <th class="text-end">Unit Aktif</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($roomTypes as $rt)
                                        <tr>
                                            <td>
                                                <div class="fw-semibold">{{ $rt->name }}</div>
                                                @if($rt->size_m2)
                                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $rt->size_m2 }} mÂ² â€¢ Maks {{ $rt->max_occupants ?? 1 }} org</div>
                                                @endif
                                            </td>
                                            <td>{{ $rt->base_price_monthly > 0 ? 'Rp ' . number_format($rt->base_price_monthly, 0, ',', '.') : '-' }}</td>
                                            <td>{{ $rt->base_price_daily > 0 ? 'Rp ' . number_format($rt->base_price_daily, 0, ',', '.') : '-' }}</td>
                                            <td class="text-end">
                                                <span class="badge bg-teal-subtle">{{ $rt->active_rooms_count ?? $rt->rooms_count ?? 0 }} Unit</span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="small text-muted fst-italic">Belum ada tipe kamar yang terdaftar pada properti ini.</div>
                    @endif
                </div>

                {{-- Facilities & Rules --}}
                @if(count($facilities) > 0 || filled($prop->rules))
                    <div class="p-3 rounded-3 border mb-3" style="background-color: var(--sk-surface);">
                        @if(count($facilities) > 0)
                            <div class="small text-muted text-uppercase fw-bold mb-2">Fasilitas Properti</div>
                            <div class="d-flex flex-wrap gap-1 mb-2">
                                @foreach($facilities as $fac)
                                    <span class="badge bg-body-secondary text-body border">{{ is_string($fac) ? $fac : '' }}</span>
                                @endforeach
                            </div>
                        @endif
                        @if(filled($prop->rules))
                            <div class="small text-muted text-uppercase fw-bold mt-2 mb-1">Peraturan Properti</div>
                            <div class="small text-muted" style="white-space: pre-line;">{{ $prop->rules }}</div>
                        @endif
                    </div>
                @endif

                {{-- Collapsible Reject Form --}}
                @if($prop->marketplace_status !== 'rejected')
                    <div class="collapse mt-3" id="rejectMarketplaceInline{{ $prop->id }}">
                        <form action="{{ route('dashboard.saas.marketplace.reject', $prop) }}" method="POST" class="p-3 rounded-3 border border-danger" style="background-color: var(--sk-surface);">
                            @csrf
                            <label class="form-label small fw-bold text-danger mb-1">
                                <i class="bi bi-exclamation-triangle me-1"></i>Alasan Penolakan (Akan Dilihat Owner)
                            </label>
                            <textarea name="rejection_reason" class="form-control form-control-sm mb-2" rows="2" required placeholder="Contoh: Alamat dan fasilitas properti belum lengkap, atau belum ada kamar aktif."></textarea>
                            <div class="text-end">
                                <button type="submit" class="btn btn-sm btn-danger rounded-3">
                                    <i class="bi bi-x-circle me-1"></i> Konfirmasi Tolak Tayang
                                </button>
                            </div>
                        </form>
                    </div>
                @endif
            </div>

            {{-- Footer --}}
            <div class="modal-footer border-top py-3 px-4 d-flex justify-content-between" style="background-color: var(--sk-surface);">
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" data-bs-dismiss="modal">Tutup</button>
                <div class="d-flex gap-2">
                    @if($prop->marketplace_status !== 'rejected')
                        <button type="button" class="btn btn-sm btn-outline-danger rounded-3" data-bs-toggle="collapse" data-bs-target="#rejectMarketplaceInline{{ $prop->id }}">
                            <i class="bi bi-x-circle me-1"></i> Tolak
                        </button>
                    @endif

                    @if($prop->marketplace_status === 'approved')
                        <form action="{{ route('dashboard.saas.marketplace.unpublish', $prop) }}" method="POST" class="m-0">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-warning text-dark fw-semibold rounded-3">
                                <i class="bi bi-eye-slash me-1"></i> Tarik Tayangan
                            </button>
                        </form>
                    @else
                        <form action="{{ route('dashboard.saas.marketplace.approve', $prop) }}" method="POST" class="m-0">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-success rounded-3 px-3 fw-semibold">
                                <i class="bi bi-check-circle-fill me-1"></i> Setujui & Tayangkan
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
