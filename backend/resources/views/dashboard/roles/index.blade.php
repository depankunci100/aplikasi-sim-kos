@extends('layouts.app')

@section('title', 'Pengaturan Role & Hak Akses Menu — SewaHunian')

@push('styles')
<style>
    .role-modal-content {
        max-height: 88vh;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }
    .role-modal-content .modal-header,
    .role-modal-content .modal-footer {
        flex-shrink: 0;
    }
    .role-modal-content .modal-body {
        overflow-y: auto;
        flex: 1 1 auto;
        min-height: 0;
    }
    .role-menu-group {
        border: 1px solid var(--sk-border, #e2e8f0);
        border-radius: 12px;
        background: var(--sk-surface-subtle, #f8fafc);
        padding: 0.85rem 1rem;
    }
    .role-menu-option {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        padding: 0.45rem 0.65rem;
        border-radius: 8px;
        border: 1px solid var(--sk-border, #e2e8f0);
        background: var(--sk-surface, #ffffff);
        cursor: pointer;
        transition: all 0.15s ease;
        user-select: none;
        margin: 0;
        width: 100%;
    }
    .role-menu-option:hover {
        border-color: #1769D2;
        background: rgba(23, 105, 210, 0.04);
    }
    .role-menu-option:has(input:checked) {
        border-color: #1769D2;
        background: rgba(23, 105, 210, 0.08);
    }
    .role-menu-option .form-check-input {
        margin: 0;
        width: 1.05rem;
        height: 1.05rem;
        flex-shrink: 0;
        border: 1.5px solid #94a3b8;
        cursor: pointer;
    }
    [data-bs-theme="dark"] .role-menu-option .form-check-input {
        border-color: #64748b;
    }
    .role-menu-option .form-check-input:checked {
        background-color: #1769D2;
        border-color: #1769D2;
    }
    .role-menu-option-label {
        font-size: 0.82rem;
        font-weight: 500;
        line-height: 1.25;
    }
    .role-prop-check .form-check-input {
        border: 1.5px solid #94a3b8;
    }
</style>
@endpush

@section('content')
@php
    $totalMenuCount = collect($menuGroups)->sum(fn ($items) => count($items));
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Pengaturan Role & Hak Akses Menu</h3>
        <p class="text-muted small mb-0">Buat role kustom untuk tim Anda dan pilih langsung menu apa saja yang boleh diakses oleh setiap role.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" class="btn btn-outline-teal btn-sm rounded-3 px-3" data-bs-toggle="modal" data-bs-target="#createStaffModal" {{ $roles->isEmpty() ? 'disabled title="Buat minimal 1 role terlebih dahulu"' : '' }}>
            <i class="bi bi-person-plus me-1"></i> Tambah Staf
        </button>
        <button type="button" class="btn btn-primary-teal btn-sm rounded-3 px-3" data-bs-toggle="modal" data-bs-target="#createRoleModal">
            <i class="bi bi-shield-plus me-1"></i> Tambah Role Baru
        </button>
    </div>
</div>

{{-- Tabs --}}
<ul class="nav nav-pills gap-2 mb-4" id="roleSettingsTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active fw-semibold rounded-pill px-3" id="roles-tab" data-bs-toggle="tab" data-bs-target="#tabRoles" type="button" role="tab">
            <i class="bi bi-shield-lock me-1"></i> Daftar Role & Menu ({{ $roles->count() }})
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link fw-semibold rounded-pill px-3" id="staff-tab" data-bs-toggle="tab" data-bs-target="#tabStaff" type="button" role="tab">
            <i class="bi bi-people me-1"></i> Staf & Penugasan Role ({{ $staffMembers->count() }})
        </button>
    </li>
</ul>

<div class="tab-content">
    {{-- TAB 1: DAFTAR ROLE --}}
    <div class="tab-pane fade show active" id="tabRoles" role="tabpanel">
        <div class="card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nama Role</th>
                            <th>Menu yang Diizinkan</th>
                            <th>Staf</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($roles as $role)
                            @php
                                $menus = $role->allowed_menus ?? [];
                                $menuLabels = [];
                                foreach ($menuGroups as $grpItems) {
                                    foreach ($grpItems as $k => $m) {
                                        if (in_array($k, $menus, true)) {
                                            $menuLabels[] = $m['label'];
                                        }
                                    }
                                }
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-bold">{{ $role->name }}</div>
                                    @if($role->description)
                                        <div class="small text-muted">{{ $role->description }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1" style="max-width: 440px;">
                                        @foreach(array_slice($menuLabels, 0, 5) as $lbl)
                                            <span class="badge bg-body-secondary text-body border" style="font-size: 0.72rem;">{{ $lbl }}</span>
                                        @endforeach
                                        @if(count($menuLabels) > 5)
                                            <span class="badge bg-teal-subtle" style="font-size: 0.72rem;">+{{ count($menuLabels) - 5 }} menu lain</span>
                                        @endif
                                    </div>
                                    <div class="small text-muted mt-1" style="font-size: 0.72rem;">Total {{ count($menuLabels) }} dari {{ $totalMenuCount }} menu</div>
                                </td>
                                <td>
                                    <span class="badge bg-body-secondary text-body">{{ $role->users_count }} Staf</span>
                                </td>
                                <td>
                                    @if($role->is_active)
                                        <span class="badge text-bg-success rounded-pill">Aktif</span>
                                    @else
                                        <span class="badge text-bg-secondary rounded-pill">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <button type="button" class="btn btn-sm btn-outline-primary rounded-3" data-bs-toggle="modal" data-bs-target="#editRoleModal{{ $role->id }}">
                                            <i class="bi bi-sliders me-1"></i> Atur Menu
                                        </button>
                                        <form action="{{ route('dashboard.roles.destroy', $role->id) }}" method="POST" class="m-0" onsubmit="return confirm('Hapus role {{ addslashes($role->name) }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-3" {{ $role->users_count > 0 ? 'disabled title="Masih digunakan oleh staf"' : 'title="Hapus Role"' }}>
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-5">
                                    <i class="bi bi-shield-lock fs-1 d-block mb-2"></i>
                                    Belum ada role kustom. Klik <strong>Tambah Role Baru</strong> untuk membuat role dan mengatur menu yang bisa diakses.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- TAB 2: STAF & PENUGASAN ROLE --}}
    <div class="tab-pane fade" id="tabStaff" role="tabpanel">
        <div class="card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nama Staf</th>
                            <th>Properti Ditugaskan</th>
                            <th>Role Aktif</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($staffMembers as $stf)
                            <tr>
                                <td>
                                    <div class="fw-bold">{{ $stf->name }}</div>
                                    <div class="small text-muted">{{ $stf->email }}{{ $stf->phone ? ' • ' . $stf->phone : '' }}</div>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach($stf->properties as $sp)
                                            <span class="badge bg-body-secondary text-body border">{{ $sp->name }}</span>
                                        @endforeach
                                    </div>
                                </td>
                                <td>
                                    @if($stf->ownerRole)
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-semibold">
                                            <i class="bi bi-shield-check me-1"></i>{{ $stf->ownerRole->name }}
                                        </span>
                                        <div class="small text-muted" style="font-size: 0.72rem;">{{ count($stf->ownerRole->allowed_menus ?? []) }} menu aktif</div>
                                    @else
                                        <span class="badge bg-body-secondary text-muted border">{{ $stf->role->label() }} (Default)</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $stf->is_active ? 'text-bg-success' : 'text-bg-secondary' }} rounded-pill">
                                        {{ $stf->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-primary rounded-3" data-bs-toggle="modal" data-bs-target="#assignStaffRoleModal{{ $stf->id }}">
                                        <i class="bi bi-person-gear me-1"></i> Ubah Role
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-5">
                                    <i class="bi bi-people fs-1 d-block mb-2"></i>
                                    Belum ada akun staf pada properti Anda. Buat role terlebih dahulu, lalu klik <strong>Tambah Staf</strong>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- MODAL TAMBAH ROLE BARU --}}
<div class="modal fade" id="createRoleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form action="{{ route('dashboard.roles.store') }}" method="POST" class="modal-content role-modal-content border-0 shadow-lg rounded-4">
            @csrf
            <div class="modal-header border-bottom py-3 px-4">
                <h5 class="modal-title fw-bold mb-0 d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3" style="width: 32px; height: 32px; background: rgba(23, 105, 210, 0.12); color: #1769D2;">
                        <i class="bi bi-shield-plus"></i>
                    </span>
                    <span>Tambah Role &amp; Hak Akses Menu</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4 text-start">
                <div class="row g-3 mb-4">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Nama Role <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-sm" placeholder="Contoh: Kasir Shift Pagi, Teknisi, Admin" required>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Deskripsi Role (Opsional)</label>
                        <input type="text" name="description" class="form-control form-control-sm" placeholder="Contoh: Khusus melayani booking, pembayaran DP, dan pelunasan.">
                    </div>
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div class="d-flex align-items-center gap-2">
                        <h6 class="fw-bold mb-0 small text-uppercase text-muted">Pilih Menu yang Boleh Diakses</h6>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle" id="createRoleMenusCount">1 / {{ $totalMenuCount }} menu</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 rounded-2" style="font-size: 0.76rem;" onclick="toggleAllMenus('createRoleMenus', true)">Pilih Semua</button>
                        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 rounded-2" style="font-size: 0.76rem;" onclick="toggleAllMenus('createRoleMenus', false)">Kosongkan</button>
                    </div>
                </div>

                <div id="createRoleMenus" class="d-grid gap-3" data-count-target="createRoleMenusCount" data-total="{{ $totalMenuCount }}">
                    @foreach($menuGroups as $groupName => $items)
                        <div class="role-menu-group">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold small">{{ $groupName }}</span>
                                <button type="button" class="btn btn-link text-primary-teal p-0 text-decoration-none fw-semibold" style="font-size: 0.74rem;" onclick="toggleGroupMenus(this)">Pilih / Batal Grup</button>
                            </div>
                            <div class="row g-2">
                                @foreach($items as $key => $meta)
                                    <div class="col-sm-6">
                                        <label class="role-menu-option" for="create_menu_{{ $key }}">
                                            <input class="form-check-input" type="checkbox" name="allowed_menus[]" value="{{ $key }}" id="create_menu_{{ $key }}"
                                                   {{ $key === 'dashboard' ? 'checked' : '' }} onchange="updateMenuCount('createRoleMenus')">
                                            <span class="role-menu-option-label">{{ $meta['label'] }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="modal-footer border-top py-3 px-4 bg-body-tertiary">
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-primary-teal rounded-3 px-4">
                    <i class="bi bi-check-lg me-1"></i> Simpan Role
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODALS EDIT ROLE --}}
@foreach($roles as $role)
<div class="modal fade" id="editRoleModal{{ $role->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form action="{{ route('dashboard.roles.update', $role->id) }}" method="POST" class="modal-content role-modal-content border-0 shadow-lg rounded-4">
            @csrf
            @method('PUT')
            <div class="modal-header border-bottom py-3 px-4">
                <h5 class="modal-title fw-bold mb-0 d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3" style="width: 32px; height: 32px; background: rgba(23, 105, 210, 0.12); color: #1769D2;">
                        <i class="bi bi-sliders"></i>
                    </span>
                    <span>Atur Menu Role: {{ $role->name }}</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4 text-start">
                <div class="row g-3 mb-4">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Nama Role <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-sm" value="{{ $role->name }}" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Deskripsi</label>
                        <input type="text" name="description" class="form-control form-control-sm" value="{{ $role->description }}">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="roleActive{{ $role->id }}" {{ $role->is_active ? 'checked' : '' }}>
                            <label class="form-check-label small fw-semibold" for="roleActive{{ $role->id }}">Aktif</label>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div class="d-flex align-items-center gap-2">
                        <h6 class="fw-bold mb-0 small text-uppercase text-muted">Menu yang Diizinkan</h6>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle" id="editRoleMenusCount{{ $role->id }}">{{ count($role->allowed_menus ?? []) }} / {{ $totalMenuCount }} menu</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 rounded-2" style="font-size: 0.76rem;" onclick="toggleAllMenus('editRoleMenus{{ $role->id }}', true)">Pilih Semua</button>
                        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 rounded-2" style="font-size: 0.76rem;" onclick="toggleAllMenus('editRoleMenus{{ $role->id }}', false)">Kosongkan</button>
                    </div>
                </div>

                <div id="editRoleMenus{{ $role->id }}" class="d-grid gap-3" data-count-target="editRoleMenusCount{{ $role->id }}" data-total="{{ $totalMenuCount }}">
                    @foreach($menuGroups as $groupName => $items)
                        <div class="role-menu-group">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold small">{{ $groupName }}</span>
                                <button type="button" class="btn btn-link text-primary-teal p-0 text-decoration-none fw-semibold" style="font-size: 0.74rem;" onclick="toggleGroupMenus(this)">Pilih / Batal Grup</button>
                            </div>
                            <div class="row g-2">
                                @foreach($items as $key => $meta)
                                    <div class="col-sm-6">
                                        <label class="role-menu-option" for="edit_{{ $role->id }}_menu_{{ $key }}">
                                            <input class="form-check-input" type="checkbox" name="allowed_menus[]" value="{{ $key }}" id="edit_{{ $role->id }}_menu_{{ $key }}"
                                                   {{ $role->hasMenu($key) ? 'checked' : '' }} onchange="updateMenuCount('editRoleMenus{{ $role->id }}')">
                                            <span class="role-menu-option-label">{{ $meta['label'] }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="modal-footer border-top py-3 px-4 bg-body-tertiary">
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-primary-teal rounded-3 px-4">
                    <i class="bi bi-check-lg me-1"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endforeach

{{-- MODAL TAMBAH STAF --}}
<div class="modal fade" id="createStaffModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form action="{{ route('dashboard.roles.staff.store') }}" method="POST" class="modal-content role-modal-content border-0 shadow-lg rounded-4">
            @csrf
            <div class="modal-header border-bottom py-3 px-4">
                <h5 class="modal-title fw-bold mb-0 d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3" style="width: 32px; height: 32px; background: rgba(23, 105, 210, 0.12); color: #1769D2;">
                        <i class="bi bi-person-plus"></i>
                    </span>
                    <span>Tambah Akun Staf Baru</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4 text-start">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control form-control-sm" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Email Login <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">No. HP / WA</label>
                        <input type="text" name="phone" class="form-control form-control-sm" placeholder="0812...">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Password Awal <span class="text-danger">*</span></label>
                    <input type="password" name="password" class="form-control form-control-sm" minlength="6" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pilih Role <span class="text-danger">*</span></label>
                    <select name="owner_role_id" class="form-select form-select-sm" required>
                        @foreach($roles->where('is_active', true) as $role)
                            <option value="{{ $role->id }}">{{ $role->name }} ({{ count($role->allowed_menus ?? []) }} menu)</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Properti yang Dikelola <span class="text-danger">*</span></label>
                    <div class="role-menu-group d-grid gap-1 role-prop-check">
                        @foreach($properties as $prop)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="property_ids[]" value="{{ $prop->id }}" id="newStaffProp{{ $prop->id }}" checked>
                                <label class="form-check-label small" for="newStaffProp{{ $prop->id }}">{{ $prop->name }} ({{ $prop->city }})</label>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top py-3 px-4 bg-body-tertiary">
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-primary-teal rounded-3 px-4">
                    <i class="bi bi-check-lg me-1"></i> Buat Akun Staf
                </button>
            </div>
        </form>
    </div>
</div>

{{-- MODALS UBAH ROLE STAF --}}
@foreach($staffMembers as $stf)
<div class="modal fade" id="assignStaffRoleModal{{ $stf->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form action="{{ route('dashboard.roles.staff.assign', $stf->id) }}" method="POST" class="modal-content role-modal-content border-0 shadow-lg rounded-4">
            @csrf
            @method('PUT')
            <div class="modal-header border-bottom py-3 px-4">
                <h5 class="modal-title fw-bold mb-0 d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3" style="width: 32px; height: 32px; background: rgba(23, 105, 210, 0.12); color: #1769D2;">
                        <i class="bi bi-person-gear"></i>
                    </span>
                    <span>Ubah Role: {{ $stf->name }}</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4 text-start">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pilih Role Kustom</label>
                    <select name="owner_role_id" class="form-select form-select-sm">
                        <option value="">-- Gunakan Role Default Bawaan ({{ $stf->role->label() }}) --</option>
                        @foreach($roles->where('is_active', true) as $role)
                            <option value="{{ $role->id }}" {{ $stf->owner_role_id == $role->id ? 'selected' : '' }}>
                                {{ $role->name }} ({{ count($role->allowed_menus ?? []) }} menu)
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-semibold">Properti Ditugaskan</label>
                    @php $assignedIds = $stf->properties->pluck('id')->all(); @endphp
                    <div class="role-menu-group d-grid gap-1 role-prop-check">
                        @foreach($properties as $prop)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="property_ids[]" value="{{ $prop->id }}" id="editStaff{{ $stf->id }}Prop{{ $prop->id }}"
                                       {{ in_array($prop->id, $assignedIds) ? 'checked' : '' }}>
                                <label class="form-check-label small" for="editStaff{{ $stf->id }}Prop{{ $prop->id }}">{{ $prop->name }}</label>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top py-3 px-4 bg-body-tertiary">
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-primary-teal rounded-3 px-4">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endforeach
@endsection

@push('scripts')
<script>
    function updateMenuCount(containerId) {
        const el = document.getElementById(containerId);
        if (!el) return;
        const targetId = el.dataset.countTarget;
        const total = el.dataset.total || el.querySelectorAll('input[type="checkbox"]').length;
        const checkedCount = el.querySelectorAll('input[type="checkbox"]:checked').length;
        const badge = document.getElementById(targetId);
        if (badge) {
            badge.textContent = checkedCount + ' / ' + total + ' menu';
        }
    }

    function toggleAllMenus(containerId, checked) {
        const el = document.getElementById(containerId);
        if (!el) return;
        el.querySelectorAll('input[type="checkbox"]').forEach(function (cb) {
            cb.checked = checked;
        });
        updateMenuCount(containerId);
    }

    function toggleGroupMenus(btn) {
        const box = btn.closest('.role-menu-group');
        if (!box) return;
        const cbs = Array.from(box.querySelectorAll('input[type="checkbox"]'));
        const allChecked = cbs.every(cb => cb.checked);
        cbs.forEach(cb => { cb.checked = !allChecked; });
        const container = box.closest('[data-count-target]');
        if (container && container.id) {
            updateMenuCount(container.id);
        }
    }
</script>
@endpush
