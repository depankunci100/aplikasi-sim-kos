<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionUpgradeRequest;
use App\Services\Saas\SubscriptionService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriptionWebController extends Controller
{
    public function __construct(
        protected SubscriptionService $subscriptionService
    ) {}

    public function index(): View
    {
        $user = Auth::user();
        $this->subscriptionService->ensureDefaultPlansExist();

        $usage = $this->subscriptionService->getUsageForUser($user);
        $plans = SubscriptionPlan::where('is_active', true)->orderBy('price_monthly')->get();
        $owner = $usage['owner'];

        $upgradeRequests = $owner
            ? SubscriptionUpgradeRequest::with(['currentPlan', 'requestedPlan', 'reviewer'])
                ->where('user_id', $owner->id)
                ->latest()
                ->get()
            : collect();

        $hasPendingRequest = $upgradeRequests->contains('status', SubscriptionUpgradeRequest::STATUS_PENDING);

        return view('dashboard.subscription.index', compact('usage', 'plans', 'upgradeRequests', 'hasPendingRequest'));
    }

    public function requestUpgrade(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $validated = $request->validate([
            'requested_plan_id' => ['required', 'exists:subscription_plans,id'],
            'billing_cycle' => ['required', 'in:monthly,semiannual,yearly'],
            'payment_reference' => ['nullable', 'string', 'max:150'],
            'payment_proof' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'payment_notes' => ['nullable', 'string', 'max:500'],
        ]);

        if ($request->hasFile('payment_proof')) {
            $validated['payment_proof_path'] = $request->file('payment_proof')->store('saas-upgrade-proofs', 'local');
        }

        try {
            $this->subscriptionService->submitUpgradeRequest($user, $validated);

            return redirect()->route('dashboard.subscription.index')
                ->with('success', 'Pengajuan upgrade ke paket Pro berhasil dikirim! Master Admin akan segera memverifikasi dan mengaktifkan paket Anda.');
        } catch (DomainException $e) {
            if (!empty($validated['payment_proof_path'])) {
                Storage::disk('local')->delete($validated['payment_proof_path']);
            }
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    public function streamProof(SubscriptionUpgradeRequest $upgradeRequest): StreamedResponse
    {
        $user = Auth::user();
        if (!$user || (!$user->isMasterAdmin() && $upgradeRequest->user_id !== $user->id)) {
            abort(403, 'Anda tidak memiliki akses untuk melihat bukti pembayaran ini.');
        }

        if (!$upgradeRequest->payment_proof_path || !Storage::disk('local')->exists($upgradeRequest->payment_proof_path)) {
            abort(404, 'File bukti pembayaran tidak ditemukan.');
        }

        return Storage::disk('local')->response($upgradeRequest->payment_proof_path);
    }
}
