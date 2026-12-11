<?php

namespace App\Http\Controllers\Web;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\Room;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionUpgradeRequest;
use App\Models\User;
use App\Services\Saas\SubscriptionService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MasterAdminSaasController extends Controller
{
    public function __construct(
        protected SubscriptionService $subscriptionService
    ) {}

    /**
     * Command Center SaaS untuk Master Admin.
     */
    public function index(): View
    {
        $this->subscriptionService->ensureDefaultPlansExist();

        $owners = User::where('role', Role::OWNER->value)->get();
        $proPlan = $this->subscriptionService->getProPlan();
        $freePlan = $this->subscriptionService->getFreePlan();

        $activeProOwnerIds = Subscription::where('status', Subscription::STATUS_ACTIVE)
            ->where('subscription_plan_id', $proPlan->id)
            ->where(function ($q) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>', now());
            })
            ->pluck('user_id')
            ->unique();

        $stats = [
            'total_owners' => $owners->count(),
            'pro_owners' => $owners->whereIn('id', $activeProOwnerIds)->count(),
            'free_owners' => $owners->whereNotIn('id', $activeProOwnerIds)->count(),
            'pending_upgrades' => SubscriptionUpgradeRequest::where('status', SubscriptionUpgradeRequest::STATUS_PENDING)->count(),
            'pending_marketplace' => Property::where('marketplace_status', Property::MARKETPLACE_PENDING)->count(),
            'approved_marketplace' => Property::where('marketplace_status', Property::MARKETPLACE_APPROVED)->count(),
            'total_properties' => Property::count(),
            'total_rooms' => Room::count(),
        ];

        $pendingUpgrades = SubscriptionUpgradeRequest::with([
                'user.ownedProperties' => fn ($q) => $q->withCount('rooms'),
                'currentPlan',
                'requestedPlan',
                'reviewer',
            ])
            ->where('status', SubscriptionUpgradeRequest::STATUS_PENDING)
            ->latest()
            ->take(5)
            ->get();

        $pendingProperties = Property::with([
                'owner',
                'marketplaceReviewer',
                'roomTypes' => fn ($q) => $q->withCount([
                    'rooms',
                    'rooms as active_rooms_count' => fn ($r) => $r->where('is_active', true),
                ]),
            ])
            ->withCount(['rooms', 'rooms as active_rooms_count' => fn ($q) => $q->where('is_active', true)])
            ->where('marketplace_status', Property::MARKETPLACE_PENDING)
            ->latest('marketplace_submitted_at')
            ->take(5)
            ->get();

        return view('dashboard.saas.index', compact('stats', 'pendingUpgrades', 'pendingProperties', 'freePlan', 'proPlan'));
    }

    /**
     * Daftar seluruh akun Owner / Tenant SaaS beserta kuota & status paket.
     */
    public function tenants(Request $request): View
    {
        $this->subscriptionService->ensureDefaultPlansExist();

        $query = User::where('role', Role::OWNER->value)
            ->with(['activeSubscription.plan'])
            ->latest();

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $owners = $query->paginate(15)->withQueryString();
        $plans = SubscriptionPlan::where('is_active', true)->orderBy('price_monthly')->get();

        $ownerUsages = [];
        foreach ($owners as $owner) {
            $ownerUsages[$owner->id] = $this->subscriptionService->getUsageForUser($owner);
        }

        // Filter opsional berdasarkan kode paket (free / pro)
        $planFilter = $request->query('plan');
        if ($planFilter) {
            $owners->setCollection(
                $owners->getCollection()->filter(function ($owner) use ($ownerUsages, $planFilter) {
                    return ($ownerUsages[$owner->id]['plan']->code ?? 'free') === $planFilter;
                })->values()
            );
        }

        return view('dashboard.saas.tenants', compact('owners', 'ownerUsages', 'plans', 'planFilter'));
    }

    /**
     * Master Admin langsung mengubah paket langganan seorang Owner (Free <-> Pro).
     */
    public function updateTenantPlan(Request $request, User $owner): RedirectResponse
    {
        if (!$owner->isOwner()) {
            return back()->with('error', 'Akun yang dipilih bukan akun Owner.');
        }

        $validated = $request->validate([
            'subscription_plan_id' => ['required', 'exists:subscription_plans,id'],
            'ends_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $plan = SubscriptionPlan::findOrFail($validated['subscription_plan_id']);
        $endsAt = !empty($validated['ends_at']) ? Carbon::parse($validated['ends_at'])->endOfDay() : null;

        $this->subscriptionService->assignPlanToOwner(
            $owner,
            $plan,
            Auth::user(),
            $validated['notes'] ?? "Paket diubah oleh Master Admin ke {$plan->name}.",
            $endsAt
        );

        return back()->with('success', "Paket langganan {$owner->name} berhasil diubah menjadi {$plan->name}.");
    }

    /**
     * Aktifkan / nonaktifkan akun Owner.
     */
    public function toggleTenantStatus(User $owner): RedirectResponse
    {
        if (!$owner->isOwner()) {
            return back()->with('error', 'Hanya akun Owner yang dapat diubah statusnya dari sini.');
        }

        $owner->update(['is_active' => !$owner->is_active]);
        $statusLabel = $owner->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Akun {$owner->name} berhasil {$statusLabel}.");
    }

    /**
     * Antrean pengajuan upgrade paket dari Owner.
     */
    public function upgrades(Request $request): View
    {
        $status = $request->query('status', 'pending');

        $query = SubscriptionUpgradeRequest::with([
                'user.ownedProperties' => fn ($q) => $q->withCount('rooms'),
                'currentPlan',
                'requestedPlan',
                'reviewer',
            ])
            ->latest();

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        $requests = $query->paginate(15)->withQueryString();
        $counts = [
            'pending' => SubscriptionUpgradeRequest::where('status', SubscriptionUpgradeRequest::STATUS_PENDING)->count(),
            'approved' => SubscriptionUpgradeRequest::where('status', SubscriptionUpgradeRequest::STATUS_APPROVED)->count(),
            'rejected' => SubscriptionUpgradeRequest::where('status', SubscriptionUpgradeRequest::STATUS_REJECTED)->count(),
        ];

        return view('dashboard.saas.upgrades', compact('requests', 'status', 'counts'));
    }

    public function approveUpgrade(Request $request, SubscriptionUpgradeRequest $upgradeRequest): RedirectResponse
    {
        $validated = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->subscriptionService->approveUpgradeRequest(
                $upgradeRequest,
                Auth::user(),
                $validated['admin_notes'] ?? null
            );

            return back()->with('success', "Upgrade paket untuk {$upgradeRequest->user->name} telah disetujui dan langsung aktif.");
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function rejectUpgrade(Request $request, SubscriptionUpgradeRequest $upgradeRequest): RedirectResponse
    {
        $validated = $request->validate([
            'admin_notes' => ['required', 'string', 'max:500'],
        ]);

        try {
            $this->subscriptionService->rejectUpgradeRequest(
                $upgradeRequest,
                Auth::user(),
                $validated['admin_notes']
            );

            return back()->with('success', "Pengajuan upgrade dari {$upgradeRequest->user->name} ditolak.");
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Antrean Persetujuan Tayang Marketplace Publik (Per Properti).
     */
    public function marketplace(Request $request): View
    {
        $status = $request->query('status', 'pending');

        $query = Property::with([
                'owner',
                'marketplaceReviewer',
                'roomTypes' => fn ($q) => $q->withCount([
                    'rooms',
                    'rooms as active_rooms_count' => fn ($r) => $r->where('is_active', true),
                ]),
            ])
            ->withCount(['rooms', 'rooms as active_rooms_count' => fn ($q) => $q->where('is_active', true)])
            ->orderByDesc('marketplace_submitted_at')
            ->latest();

        if ($status && $status !== 'all') {
            $query->where('marketplace_status', $status);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $properties = $query->paginate(15)->withQueryString();
        $counts = [
            'pending' => Property::where('marketplace_status', Property::MARKETPLACE_PENDING)->count(),
            'approved' => Property::where('marketplace_status', Property::MARKETPLACE_APPROVED)->count(),
            'rejected' => Property::where('marketplace_status', Property::MARKETPLACE_REJECTED)->count(),
            'draft' => Property::where('marketplace_status', Property::MARKETPLACE_DRAFT)->count(),
        ];

        return view('dashboard.saas.marketplace', compact('properties', 'status', 'counts'));
    }

    public function approveMarketplace(Property $property): RedirectResponse
    {
        $property->update([
            'marketplace_status' => Property::MARKETPLACE_APPROVED,
            'marketplace_reviewed_at' => now(),
            'marketplace_reviewed_by' => Auth::id(),
            'marketplace_rejection_reason' => null,
        ]);

        return back()->with('success', "Properti {$property->name} disetujui dan kini tampil di Marketplace Publik.");
    }

    public function rejectMarketplace(Request $request, Property $property): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        $property->update([
            'marketplace_status' => Property::MARKETPLACE_REJECTED,
            'marketplace_reviewed_at' => now(),
            'marketplace_reviewed_by' => Auth::id(),
            'marketplace_rejection_reason' => $validated['rejection_reason'],
        ]);

        return back()->with('success', "Pengajuan tayang Marketplace untuk {$property->name} ditolak.");
    }

    public function unpublishMarketplace(Property $property): RedirectResponse
    {
        $property->update([
            'marketplace_status' => Property::MARKETPLACE_DRAFT,
            'marketplace_reviewed_at' => now(),
            'marketplace_reviewed_by' => Auth::id(),
        ]);

        return back()->with('success', "Properti {$property->name} telah ditarik dari Marketplace Publik.");
    }

    /**
     * Manajemen konfigurasi paket SaaS (Free & Pro).
     */
    public function plans(): View
    {
        $this->subscriptionService->ensureDefaultPlansExist();
        $plans = SubscriptionPlan::withCount([
            'subscriptions as active_subscribers_count' => fn ($q) => $q->where('status', Subscription::STATUS_ACTIVE),
        ])->orderBy('price_monthly')->get();

        return view('dashboard.saas.plans', compact('plans'));
    }

    public function updatePlan(Request $request, SubscriptionPlan $plan): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'price_monthly' => ['required', 'numeric', 'min:0'],
            'price_semiannual' => ['required', 'numeric', 'min:0'],
            'price_yearly' => ['required', 'numeric', 'min:0'],
            'max_rooms' => ['nullable', 'integer', 'min:1'],
            'max_properties' => ['nullable', 'integer', 'min:1'],
            'has_financial_reports' => ['nullable', 'boolean'],
            'has_accounting' => ['nullable', 'boolean'],
            'has_export' => ['nullable', 'boolean'],
        ]);

        $plan->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price_monthly' => $validated['price_monthly'],
            'price_semiannual' => $validated['price_semiannual'],
            'price_yearly' => $validated['price_yearly'],
            'max_rooms' => $request->filled('max_rooms') ? (int) $validated['max_rooms'] : null,
            'max_properties' => $request->filled('max_properties') ? (int) $validated['max_properties'] : null,
            'has_financial_reports' => $request->boolean('has_financial_reports'),
            'has_accounting' => $request->boolean('has_accounting'),
            'has_export' => $request->boolean('has_export'),
        ]);

        return back()->with('success', "Konfigurasi paket {$plan->name} berhasil diperbarui.");
    }
}
