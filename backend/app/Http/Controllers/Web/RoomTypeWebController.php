<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\RoomType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RoomTypeWebController extends Controller
{
    public function index(Request $request): View
    {
        $user = auth()->user();

        if ($user->isMasterAdmin() || $user->isSuperAdmin()) {
            $properties = Property::where('is_active', true)->orderBy('name')->get();
        } else {
            $propertyIds = DB::table('property_users')->where('user_id', $user->id)->pluck('property_id');
            $properties = Property::whereIn('id', $propertyIds)->where('is_active', true)->orderBy('name')->get();
        }

        $allowedPropertyIds = $properties->pluck('id')->all();

        $query = RoomType::with('property:id,name,city')
            ->withCount('rooms')
            ->whereIn('property_id', $allowedPropertyIds)
            ->orderBy('property_id')
            ->orderBy('name');

        if ($request->filled('property_id')) {
            $query->where('property_id', (int) $request->property_id);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $roomTypes = $query->paginate(15)->withQueryString();

        $allTypes = RoomType::whereIn('property_id', $allowedPropertyIds)->withCount('rooms')->get();
        $summary = [
            'total_types' => $allTypes->count(),
            'total_rooms' => $allTypes->sum('rooms_count'),
            'avg_monthly' => $allTypes->where('base_price_monthly', '>', 0)->avg('base_price_monthly') ?? 0,
        ];

        return view('dashboard.room_types.index', compact('roomTypes', 'properties', 'summary'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $this->sanitizePriceInputs($request);

        $validated = $request->validate([
            'property_id' => ['required', 'exists:properties,id'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'base_price_monthly' => ['required', 'numeric', 'min:0'],
            'base_price_quarterly' => ['nullable', 'numeric', 'min:0'],
            'base_price_semiannual' => ['nullable', 'numeric', 'min:0'],
            'base_price_daily' => ['nullable', 'numeric', 'min:0'],
            'base_price_yearly' => ['nullable', 'numeric', 'min:0'],
            'max_occupants' => ['nullable', 'integer', 'min:1', 'max:20'],
            'size_m2' => ['nullable', 'numeric', 'min:1', 'max:1000'],
            'facilities_text' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->assertPropertyAccess($user, (int) $validated['property_id']);

        RoomType::create([
            'property_id' => (int) $validated['property_id'],
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'base_price_monthly' => (float) ($validated['base_price_monthly'] ?? 0),
            'base_price_quarterly' => (float) ($validated['base_price_quarterly'] ?? 0),
            'base_price_semiannual' => (float) ($validated['base_price_semiannual'] ?? 0),
            'base_price_daily' => (float) ($validated['base_price_daily'] ?? 0),
            'base_price_yearly' => (float) ($validated['base_price_yearly'] ?? 0),
            'max_occupants' => (int) ($validated['max_occupants'] ?? 1),
            'size_m2' => $request->filled('size_m2') ? (float) $validated['size_m2'] : null,
            'facilities' => $this->parseFacilities($validated['facilities_text'] ?? null),
            'photos' => [],
        ]);

        return back()->with('success', "Tipe kamar \"{$validated['name']}\" berhasil ditambahkan.");
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $user = auth()->user();
        $roomType = RoomType::findOrFail($id);
        $this->assertPropertyAccess($user, (int) $roomType->property_id);

        $this->sanitizePriceInputs($request);

        $validated = $request->validate([
            'property_id' => ['required', 'exists:properties,id'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'base_price_monthly' => ['required', 'numeric', 'min:0'],
            'base_price_quarterly' => ['nullable', 'numeric', 'min:0'],
            'base_price_semiannual' => ['nullable', 'numeric', 'min:0'],
            'base_price_daily' => ['nullable', 'numeric', 'min:0'],
            'base_price_yearly' => ['nullable', 'numeric', 'min:0'],
            'max_occupants' => ['nullable', 'integer', 'min:1', 'max:20'],
            'size_m2' => ['nullable', 'numeric', 'min:1', 'max:1000'],
            'facilities_text' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->assertPropertyAccess($user, (int) $validated['property_id']);

        $roomType->update([
            'property_id' => (int) $validated['property_id'],
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'base_price_monthly' => (float) ($validated['base_price_monthly'] ?? 0),
            'base_price_quarterly' => (float) ($validated['base_price_quarterly'] ?? 0),
            'base_price_semiannual' => (float) ($validated['base_price_semiannual'] ?? 0),
            'base_price_daily' => (float) ($validated['base_price_daily'] ?? 0),
            'base_price_yearly' => (float) ($validated['base_price_yearly'] ?? 0),
            'max_occupants' => (int) ($validated['max_occupants'] ?? 1),
            'size_m2' => $request->filled('size_m2') ? (float) $validated['size_m2'] : null,
            'facilities' => $this->parseFacilities($validated['facilities_text'] ?? null),
        ]);

        return back()->with('success', "Tipe kamar \"{$roomType->name}\" berhasil diperbarui.");
    }

    public function destroy(int $id): RedirectResponse
    {
        $user = auth()->user();
        $roomType = RoomType::withCount('rooms')->findOrFail($id);
        $this->assertPropertyAccess($user, (int) $roomType->property_id);

        if ($roomType->rooms_count > 0) {
            return back()->with('error', "Tipe kamar \"{$roomType->name}\" tidak dapat dihapus karena masih digunakan oleh {$roomType->rooms_count} kamar.");
        }

        $name = $roomType->name;
        $roomType->delete();

        return back()->with('success', "Tipe kamar \"{$name}\" berhasil dihapus.");
    }

    private function sanitizePriceInputs(Request $request): void
    {
        $clean = [];
        foreach (['base_price_monthly', 'base_price_quarterly', 'base_price_semiannual', 'base_price_daily', 'base_price_yearly'] as $field) {
            if ($request->has($field)) {
                $digits = preg_replace('/[^\d]/', '', (string) $request->input($field));
                $clean[$field] = $digits === '' ? 0 : (float) $digits;
            }
        }
        if (!empty($clean)) {
            $request->merge($clean);
        }
    }

    private function parseFacilities(?string $text): array
    {
        if (!$text) {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $text)), fn ($item) => $item !== ''));
    }

    private function assertPropertyAccess($user, int $propertyId): void
    {
        if ($user->isMasterAdmin() || $user->isSuperAdmin()) {
            return;
        }

        $hasAccess = DB::table('property_users')
            ->where('user_id', $user->id)
            ->where('property_id', $propertyId)
            ->exists();

        if (!$hasAccess) {
            abort(403, 'Anda tidak memiliki akses ke properti ini.');
        }
    }
}
