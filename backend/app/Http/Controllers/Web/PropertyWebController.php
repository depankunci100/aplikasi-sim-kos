<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\RoomType;
use App\Services\Saas\SubscriptionService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PropertyWebController extends Controller
{
    public function __construct(
        protected SubscriptionService $subscriptionService
    ) {}

    public function index(Request $request): View
    {
        $user = Auth::user();

        $query = Property::with(['owner', 'marketplaceReviewer'])
            ->withCount(['rooms', 'rooms as active_rooms_count' => fn ($q) => $q->where('is_active', true)]);

        if (!$user->isMasterAdmin()) {
            $allowedIds = $user->properties()->pluck('properties.id')->toArray();
            $ownedIds = Property::where('owner_id', $user->id)->pluck('id')->toArray();
            $query->whereIn('id', array_unique(array_merge($allowedIds, $ownedIds)));
        }

        if ($request->filled('marketplace_status')) {
            $query->where('marketplace_status', $request->marketplace_status);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }

        $properties = $query->latest()->paginate(12)->withQueryString();
        $usage = $this->subscriptionService->getUsageForUser($user);

        return view('dashboard.properties.index', compact('properties', 'usage'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (!$user->hasRole('master_admin', 'owner')) {
            abort(403, 'Hanya Owner atau Master Admin yang dapat menambahkan properti baru.');
        }

        try {
            $this->subscriptionService->assertCanCreateProperty($user);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', 'in:kos,guesthouse,hybrid'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'facilities' => ['nullable', 'string'],
            'rules' => ['nullable', 'string'],
            'dp_required' => ['nullable', 'boolean'],
            'dp_type' => ['nullable', 'in:fixed,percentage'],
            'dp_amount' => ['nullable', 'numeric', 'min:0'],
            'dp_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'deposit_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $facilities = !empty($validated['facilities'])
            ? array_values(array_filter(array_map('trim', explode(',', $validated['facilities']))))
            : [];

        DB::transaction(function () use ($user, $validated, $facilities, $request) {
            $property = Property::create([
                'owner_id' => $user->isOwner() ? $user->id : null,
                'code' => 'PROP-' . strtoupper(Str::random(6)),
                'name' => $validated['name'],
                'type' => $validated['type'],
                'address' => $validated['address'],
                'city' => $validated['city'],
                'province' => $validated['province'] ?? null,
                'phone' => $validated['phone'] ?? $user->phone,
                'facilities' => $facilities,
                'rules' => $validated['rules'] ?? null,
                'is_active' => true,
                'marketplace_status' => $user->isMasterAdmin()
                    ? Property::MARKETPLACE_APPROVED
                    : Property::MARKETPLACE_DRAFT,
                'marketplace_reviewed_at' => $user->isMasterAdmin() ? now() : null,
                'marketplace_reviewed_by' => $user->isMasterAdmin() ? $user->id : null,
                'dp_required' => $request->boolean('dp_required'),
                'dp_type' => $validated['dp_type'] ?? 'percentage',
                'dp_amount' => $validated['dp_amount'] ?? 0,
                'dp_percentage' => $validated['dp_percentage'] ?? 30,
                'deposit_amount' => $validated['deposit_amount'] ?? 0,
            ]);

            if ($user->isOwner()) {
                $property->users()->syncWithoutDetaching([$user->id => ['role' => 'owner']]);
            }

            RoomType::create([
                'property_id' => $property->id,
                'name' => 'Standard Room',
                'description' => 'Tipe kamar standar default.',
                'base_price_monthly' => 1000000,
                'base_price_daily' => 120000,
                'base_price_yearly' => 11000000,
                'max_occupants' => 1,
                'size_m2' => 12,
                'facilities' => ['Kasur', 'Lemari', 'WiFi'],
                'photos' => [],
            ]);
        });

        return redirect()->route('dashboard.properties.index')
            ->with('success', 'Properti baru berhasil ditambahkan. Ajukan izin tayang Marketplace agar properti tampil di halaman depan.');
    }

    public function update(Request $request, Property $property): RedirectResponse
    {
        $user = Auth::user();
        if (!$user->isMasterAdmin() && !$this->userCanManageProperty($user, $property)) {
            abort(403, 'Anda tidak memiliki akses untuk mengubah properti ini.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', 'in:kos,guesthouse,hybrid'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'facilities' => ['nullable', 'string'],
            'rules' => ['nullable', 'string'],
            'dp_required' => ['nullable', 'boolean'],
            'dp_type' => ['nullable', 'in:fixed,percentage'],
            'dp_amount' => ['nullable', 'numeric', 'min:0'],
            'dp_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'deposit_amount' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $facilities = !empty($validated['facilities'])
            ? array_values(array_filter(array_map('trim', explode(',', $validated['facilities']))))
            : [];

        $property->update([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'address' => $validated['address'],
            'city' => $validated['city'],
            'province' => $validated['province'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'facilities' => $facilities,
            'rules' => $validated['rules'] ?? null,
            'dp_required' => $request->boolean('dp_required'),
            'dp_type' => $validated['dp_type'] ?? 'percentage',
            'dp_amount' => $validated['dp_amount'] ?? 0,
            'dp_percentage' => $validated['dp_percentage'] ?? 30,
            'deposit_amount' => $validated['deposit_amount'] ?? 0,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $property->is_active,
        ]);

        return redirect()->route('dashboard.properties.index')
            ->with('success', "Properti {$property->name} berhasil diperbarui.");
    }

    /**
     * Owner mengajukan properti untuk tampil di Marketplace Publik (menunggu izin Master Admin).
     */
    public function submitMarketplace(Property $property): RedirectResponse
    {
        $user = Auth::user();
        if (!$user->isMasterAdmin() && !$this->userCanManageProperty($user, $property)) {
            abort(403, 'Anda tidak memiliki akses untuk mengajukan properti ini.');
        }

        if ($property->marketplace_status === Property::MARKETPLACE_APPROVED) {
            return back()->with('info', "Properti {$property->name} sudah tayang di Marketplace.");
        }

        $property->update([
            'marketplace_status' => Property::MARKETPLACE_PENDING,
            'marketplace_submitted_at' => now(),
            'marketplace_rejection_reason' => null,
        ]);

        return back()->with('success', "Pengajuan tayang Marketplace untuk {$property->name} telah dikirim. Menunggu persetujuan Master Admin.");
    }

    /**
     * Owner menarik kembali pengajuan / menyembunyikan properti dari Marketplace ke Draft.
     */
    public function withdrawMarketplace(Property $property): RedirectResponse
    {
        $user = Auth::user();
        if (!$user->isMasterAdmin() && !$this->userCanManageProperty($user, $property)) {
            abort(403);
        }

        $property->update([
            'marketplace_status' => Property::MARKETPLACE_DRAFT,
            'marketplace_rejection_reason' => null,
        ]);

        return back()->with('success', "Properti {$property->name} dikembalikan ke status Draft dan tidak ditampilkan di Marketplace.");
    }

    protected function userCanManageProperty($user, Property $property): bool
    {
        if ($property->owner_id === $user->id) {
            return true;
        }

        return $user->properties()
            ->where('properties.id', $property->id)
            ->wherePivotIn('role', ['owner', 'manager'])
            ->exists();
    }
}
