@extends('layouts.app')

@section('title', 'Ajukan Tiket Perbaikan - SewaHunian')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="d-flex align-items-center gap-3 mb-4">
            <a href="{{ route('dashboard.maintenance.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div>
                <h4 class="fw-bold mb-0">Ajukan Tiket Perbaikan (Maintenance)</h4>
                <p class="text-muted small mb-0">Isi formulir berikut untuk melaporkan kerusakan atau kebutuhan perbaikan.</p>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <form action="{{ route('dashboard.maintenance.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="row g-3">
                        <div class="col-md-6">
                            @php
                                $selectedPropId = old('property_id', $preselectedAsset?->property_id);
                                $selectedRoomId = old('room_id', $preselectedAsset?->room_id);
                                $selectedAssetId = old('asset_id', $preselectedAsset?->id);
                            @endphp
                            <label class="form-label fw-semibold">Properti <span class="text-danger">*</span></label>
                            <select name="property_id" id="propertySelect" class="form-select @error('property_id') is-invalid @enderror" required>
                                <option value="">-- Pilih Properti --</option>
                                @foreach($properties as $prop)
                                    @php
                                        $propAssetsPayload = $prop->assets->map(fn ($a) => [
                                            'id' => $a->id,
                                            'asset_code' => $a->asset_code,
                                            'name' => $a->name,
                                            'category' => $a->category,
                                            'room_id' => $a->room_id,
                                            'location_name' => $a->location_name,
                                        ])->values();
                                    @endphp
                                    <option value="{{ $prop->id }}"
                                            {{ $selectedPropId == $prop->id ? 'selected' : '' }}
                                            data-rooms='@json($prop->rooms)'
                                            data-assets='@json($propAssetsPayload)'>
                                        {{ $prop->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('property_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Kamar (Opsional)</label>
                            <select name="room_id" id="roomSelect" class="form-select @error('room_id') is-invalid @enderror">
                                <option value="">Area Bersama / Seluruh Properti</option>
                            </select>
                            <div class="form-text">Biarkan kosong jika kerusakan berada pada fasilitas umum kos.</div>
                            @error('room_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">
                                <i class="bi bi-box-seam text-primary-teal me-1"></i>Aset / Inventaris Terkait (Opsional)
                            </label>
                            <select name="asset_id" id="assetSelect" class="form-select @error('asset_id') is-invalid @enderror">
                                <option value="">-- Tidak Ditautkan ke Aset Tertentu --</option>
                            </select>
                            <div class="form-text">Pilih aset yang tercatat di menu <strong>Aset & Inventaris</strong> agar riwayat & biaya perbaikannya otomatis terekam pada kartu aset.</div>
                            @error('asset_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Kategori Kerusakan <span class="text-danger">*</span></label>
                            <select name="category" class="form-select @error('category') is-invalid @enderror" required>
                                @foreach(\App\Enums\MaintenanceCategory::cases() as $cat)
                                    <option value="{{ $cat->value }}" {{ old('category') == $cat->value ? 'selected' : '' }}>
                                        {{ $cat->label() }}
                                    </option>
                                @endforeach
                            </select>
                            @error('category') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Tingkat Prioritas <span class="text-danger">*</span></label>
                            <select name="priority" class="form-select @error('priority') is-invalid @enderror" required>
                                <option value="low" {{ old('priority') == 'low' ? 'selected' : '' }}>Rendah (SLA 72 Jam)</option>
                                <option value="normal" {{ (old('priority', 'normal')) == 'normal' ? 'selected' : '' }}>Normal (SLA 48 Jam)</option>
                                <option value="high" {{ old('priority') == 'high' ? 'selected' : '' }}>Tinggi (SLA 24 Jam)</option>
                                <option value="urgent" {{ old('priority') == 'urgent' ? 'selected' : '' }}>Darurat / Urgent (SLA 6 Jam)</option>
                            </select>
                            @error('priority') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">Judul Masalah / Kerusakan <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title') }}" placeholder="Contoh: Lampu kamar mandi mati & saklar longgar" required>
                            @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">Deskripsi Lengkap <span class="text-danger">*</span></label>
                            <textarea name="description" rows="4" class="form-control @error('description') is-invalid @enderror" placeholder="Jelaskan detail kerusakan, lokasi tepat, dan kondisi saat ini..." required>{{ old('description') }}</textarea>
                            @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">Foto Kondisi Awal (Maks. 5MB, format JPG/PNG/WebP)</label>
                            <input type="file" name="photos_before[]" class="form-control @error('photos_before') is-invalid @enderror" multiple accept="image/jpeg,image/png,image/webp">
                            <div class="form-text">Unggah foto bukti kerusakan agar mempermudah teknisi dalam diagnosis awal.</div>
                            @error('photos_before') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-12 mt-4 d-flex justify-content-end gap-2">
                            <a href="{{ route('dashboard.maintenance.index') }}" class="btn btn-outline-secondary">Batal</a>
                            <button type="submit" class="btn btn-primary-teal px-4">Kirim Laporan Perbaikan</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const propSelect = document.getElementById('propertySelect');
        const roomSelect = document.getElementById('roomSelect');
        const assetSelect = document.getElementById('assetSelect');
        const initialRoomId = "{{ $selectedRoomId }}";
        const initialAssetId = "{{ $selectedAssetId }}";

        function updateAssets(preferredAssetId) {
            const selectedOpt = propSelect.options[propSelect.selectedIndex];
            const currentRoomId = roomSelect.value;
            const targetAssetId = preferredAssetId !== undefined ? preferredAssetId : assetSelect.value;
            assetSelect.innerHTML = '<option value="">-- Tidak Ditautkan ke Aset Tertentu --</option>';

            if (!selectedOpt || !selectedOpt.dataset.assets) return;

            try {
                const assets = JSON.parse(selectedOpt.dataset.assets);
                assets.forEach(a => {
                    // Jika kamar dipilih, tampilkan aset di kamar tersebut + aset area bersama (room_id null)
                    if (currentRoomId && a.room_id && String(a.room_id) !== String(currentRoomId)) {
                        return;
                    }
                    const opt = document.createElement('option');
                    opt.value = a.id;
                    const loc = a.location_name ? ` • ${a.location_name}` : '';
                    opt.textContent = `[${a.asset_code}] ${a.name}${loc}`;
                    if (targetAssetId && String(a.id) === String(targetAssetId)) {
                        opt.selected = true;
                    }
                    assetSelect.appendChild(opt);
                });
            } catch (e) {}
        }

        function updateRooms(isInitial) {
            const selectedOpt = propSelect.options[propSelect.selectedIndex];
            roomSelect.innerHTML = '<option value="">Area Bersama / Seluruh Properti</option>';

            if (!selectedOpt || !selectedOpt.dataset.rooms) {
                updateAssets(isInitial ? initialAssetId : '');
                return;
            }

            const oldRoomId = isInitial ? initialRoomId : '';
            try {
                const rooms = JSON.parse(selectedOpt.dataset.rooms);
                rooms.forEach(r => {
                    const opt = document.createElement('option');
                    opt.value = r.id;
                    opt.textContent = `Kamar ${r.room_number}`;
                    if (oldRoomId && String(r.id) === String(oldRoomId)) {
                        opt.selected = true;
                    }
                    roomSelect.appendChild(opt);
                });
            } catch (e) {}

            updateAssets(isInitial ? initialAssetId : '');
        }

        propSelect.addEventListener('change', function() { updateRooms(false); });
        roomSelect.addEventListener('change', function() { updateAssets(); });
        if (propSelect.value) updateRooms(true);
    });
</script>
@endpush
@endsection
