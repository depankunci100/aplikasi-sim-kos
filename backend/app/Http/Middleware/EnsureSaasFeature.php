<?php

namespace App\Http\Middleware;

use App\Services\Saas\SubscriptionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSaasFeature
{
    public function __construct(
        protected SubscriptionService $subscriptionService
    ) {}

    /**
     * Batasi fitur Pro (Laporan Keuangan, Akuntansi, Export) bagi pengguna paket Free.
     */
    public function handle(Request $request, Closure $next, string $feature = 'financial_reports'): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        if ($user->isMasterAdmin()) {
            return $next($request);
        }

        $allowed = match ($feature) {
            'accounting' => $this->subscriptionService->canAccessAccounting($user),
            default => $this->subscriptionService->canAccessFinancialReports($user),
        };

        if ($allowed) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => false,
                'code' => 'SAAS_UPGRADE_REQUIRED',
                'message' => 'Fitur Laporan Keuangan & Akuntansi hanya tersedia pada paket Pro. Silakan upgrade paket Anda.',
            ], 403);
        }

        $usage = $this->subscriptionService->getUsageForUser($user);
        $proPlan = $this->subscriptionService->getProPlan();

        return response()->view('dashboard.saas.upgrade_required', [
            'feature' => $feature,
            'usage' => $usage,
            'proPlan' => $proPlan,
        ], 403);
    }
}
