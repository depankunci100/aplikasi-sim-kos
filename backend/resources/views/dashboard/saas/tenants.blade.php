@extends('layouts.app')

@section('title', 'Kelola Owner SaaS — Master Admin')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <span class="sk-badge-master mb-1"><i class="bi bi-shield-fill-check"></i> Master Admin SaaS</span>
        <h3 class="fw-bold mb-1">Kelola Owner / Tenant SaaS</h3>
        <p class="text-muted small mb-0">Atur paket langganan Free ↔ Pro, pantau kuota kamar, dan kelola status aktif akun pemilik kos.</p>
    </div>
</div>

<div class="card">
    <div class="card-header py-3">
        <form method="GET" action="{{ route('dashboard.saas.tenants') }}" class="row g-2 align-items-center">
            <div class="col-md-5">
                <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Cari nama, email, atau no. HP Owner...">
            </div>
            <div class="col-md-3">
                <select name="plan" class="form-select form-select-sm">
                    <option value="">Semua Paket</option>
                    <option value="free" {{ $planFilter === 'free' ? 'selected' : '' }}>Paket Free</option>
                    <option value="pro" {{ $planFilter === 'pro' ? 'selected' : '' }}>Paket Pro</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary-teal">Filter</button>
                <a href="{{ route('dashboard.saas.tenants') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Owner</th>
                    <th>Paket Aktif</th>
                    <th>Pemakaian Kuota</th>
                    <th>Status Akun</th>
                    <th class="text-end">Aksi Master Admin</th>
                </tr>
            </thead>
            <tbody>
                @forelse($owners as $owner)
                    @php $usage = $ownerUsages[$owner->id]; @endphp
                    <tr>
                        <td>
                            <div class="fw-bold">{{ $owner->name }}</div>
                            <div class="small text-muted">{{ $owner->email }} • {{ $owner->phone }}</div>
                        </td>
                        <td>
                            <span class="{{ $usage['is_pro'] ? 'sk-badge-pro' : 'sk-badge-free' }}">{{ $usage['plan']->name }}</span>
                            @if($usage['subscription'] && $usage['subscription']->ends_at)
                                <div class="text-muted mt-1" style="font-size: 0.74rem;">s/d {{ $usage['subscription']->ends_at->format('d M Y') }}</div>
                            @endif
                        </td>
                        <td class="small">
                            <div>Kamar: <strong>{{ $usage['rooms_count'] }}</strong> / {{ $usage['max_rooms'] ?? '∞' }}</div>
                            <div>Properti: <strong>{{ $usage['properties_count'] }}</strong> / {{ $usage['max_properties'] ?? '∞' }}</div>
                        </td>
                        <td>
                            @if($owner->is_active)
                                <span class="badge text-bg-success rounded-pill">Aktif</span>
                            @else
                                <span class="badge text-bg-danger rounded-pill">Nonaktif</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <button type="button" class="btn btn-sm btn-outline-teal rounded-3" data-bs-toggle="modal" data-bs-target="#changePlanModal{{ $owner->id }}">
                                    <i class="bi bi-sliders me-1"></i> Ubah Paket
                                </button>
                                <form action="{{ route('dashboard.saas.tenants.toggle', $owner) }}" method="POST" class="m-0">
                                    @csrf
                                    <button type="submit" class="btn btn-sm {{ $owner->is_active ? 'btn-outline-danger' : 'btn-outline-success' }} rounded-3">
                                        {{ $owner->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>

                    <!-- Change Plan Modal -->
                    <div class="modal fade" id="changePlanModal{{ $owner->id }}" tabindex="-1">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content rounded-4">
                                <div class="modal-header">
                                    <h6 class="modal-title fw-bold">Ubah Paket SaaS: {{ $owner->name }}</h6>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <form action="{{ route('dashboard.saas.tenants.plan', $owner) }}" method="POST">
                                    @csrf
                                    <div class="modal-body text-start">
                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold">Pilih Paket</label>
                                            <select name="subscription_plan_id" class="form-select" required>
                                                @foreach($plans as $plan)
                                                    <option value="{{ $plan->id }}" {{ $usage['plan']->id === $plan->id ? 'selected' : '' }}>
                                                        {{ $plan->name }} ({{ $plan->max_rooms ? "Maks. {$plan->max_rooms} kamar" : 'Unlimited kamar' }})
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold">Masa Berlaku Hingga (Opsional)</label>
                                            <input type="date" name="ends_at" class="form-control" value="{{ $usage['subscription']?->ends_at?->toDateString() }}">
                                            <div class="form-text small">Kosongkan untuk tanpa batas waktu berakhir.</div>
                                        </div>
                                        <div class="mb-0">
                                            <label class="form-label small fw-semibold">Catatan Perubahan</label>
                                            <input type="text" name="notes" class="form-control" placeholder="Contoh: Aktivasi manual oleh Master Admin">
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" class="btn btn-sm btn-primary-teal">Simpan Paket</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-5">Belum ada akun Owner terdaftar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($owners->hasPages())
        <div class="card-footer">{{ $owners->links() }}</div>
    @endif
</div>
@endsection
