<?php

namespace App\Http\Controllers\Web;

use App\Enums\InvoiceStatus;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PelunasanWebController extends Controller
{
    public function index(Request $request): View
    {
        $user = auth()->user();
        $statusFilter = $request->query('status', 'outstanding');

        $baseQuery = Invoice::with(['booking.room.roomType', 'property', 'user', 'payments'])
            ->whereNotNull('booking_id')
            ->where('status', '!=', InvoiceStatus::CANCELLED->value)
            ->whereHas('booking', fn ($b) => $b->whereNotIn('status', ['cancelled', 'rejected']));

        if ($user->isTenant()) {
            $baseQuery->where('user_id', $user->id);
        } elseif (!$user->isMasterAdmin()) {
            $propertyIds = DB::table('property_users')->where('user_id', $user->id)->pluck('property_id');
            $baseQuery->whereIn('property_id', $propertyIds);
        }

        // KPI summary
        $outstandingInvoices = (clone $baseQuery)
            ->whereIn('status', [InvoiceStatus::PARTIALLY_PAID->value, InvoiceStatus::UNPAID->value])
            ->get(['total_amount', 'paid_amount', 'status']);

        $counts = [
            'outstanding' => $outstandingInvoices->count(),
            'dp' => $outstandingInvoices->where('status', InvoiceStatus::PARTIALLY_PAID)->count(),
            'unpaid' => $outstandingInvoices->where('status', InvoiceStatus::UNPAID)->count(),
            'paid' => (clone $baseQuery)->where('status', InvoiceStatus::PAID->value)->count(),
        ];

        $kpis = [
            'total_dp_masuk' => (float) $outstandingInvoices->sum('paid_amount'),
            'total_sisa_pelunasan' => (float) $outstandingInvoices->sum(fn ($inv) => max(0, (float) $inv->total_amount - (float) $inv->paid_amount)),
        ];

        $query = clone $baseQuery;

        if ($statusFilter === 'outstanding') {
            $query->whereIn('status', [InvoiceStatus::PARTIALLY_PAID->value, InvoiceStatus::UNPAID->value])
                ->orderByRaw("CASE WHEN status = 'partially_paid' THEN 0 ELSE 1 END");
        } elseif ($statusFilter === 'dp') {
            $query->where('status', InvoiceStatus::PARTIALLY_PAID->value);
        } elseif ($statusFilter === 'unpaid') {
            $query->where('status', InvoiceStatus::UNPAID->value);
        } elseif ($statusFilter === 'paid') {
            $query->where('status', InvoiceStatus::PAID->value);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('booking', function ($b) use ($search) {
                        $b->where('booking_code', 'like', "%{$search}%")
                            ->orWhere('guest_name', 'like', "%{$search}%")
                            ->orWhereHas('room', fn ($r) => $r->where('room_number', 'like', "%{$search}%"));
                    })
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
            });
        }

        $invoices = $query->latest()->paginate(15)->withQueryString();

        return view('dashboard.pelunasan.index', compact('invoices', 'statusFilter', 'counts', 'kpis'));
    }

    public function pay(Request $request, int $id): RedirectResponse
    {
        $user = auth()->user();

        if ($user->isTenant()) {
            return back()->with('error', 'Hanya pengelola/kasir yang dapat memproses pelunasan dari menu ini.');
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1000'],
            'payment_method' => ['required', 'in:cash,manual_transfer,qris,payment_gateway'],
            'sender_name' => ['nullable', 'string', 'max:150'],
            'proof_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $proofPath = null;
        if ($request->hasFile('proof_photo')) {
            $proofPath = $request->file('proof_photo')->store('payment_proofs', 'local');
        }

        try {
            $result = DB::transaction(function () use ($id, $user, $validated, $proofPath) {
                $invoice = Invoice::with('booking')->where('id', $id)->lockForUpdate()->firstOrFail();

                if (!$user->isMasterAdmin()) {
                    $hasAccess = DB::table('property_users')
                        ->where('user_id', $user->id)
                        ->where('property_id', $invoice->property_id)
                        ->exists();
                    if (!$hasAccess) {
                        abort(403, 'Anda tidak memiliki akses pada properti invoice ini.');
                    }
                }

                $remaining = $invoice->remaining_balance;
                if ($remaining <= 0) {
                    throw new \DomainException("Invoice {$invoice->invoice_number} sudah lunas.");
                }

                $payAmount = round((float) $validated['amount'], 2);
                if ($payAmount > $remaining + 0.01) {
                    throw new \DomainException('Nominal pelunasan (Rp ' . number_format($payAmount, 0, ',', '.') . ') melebihi sisa tagihan (Rp ' . number_format($remaining, 0, ',', '.') . ').');
                }

                $isFullSettlement = $payAmount >= $remaining;

                $payment = Payment::create([
                    'payment_code' => 'PAY-' . date('Ymd') . '-' . strtoupper(Str::random(6)),
                    'invoice_id' => $invoice->id,
                    'user_id' => $invoice->user_id ?? $user->id,
                    'payment_method' => $validated['payment_method'],
                    'amount' => $payAmount,
                    'sender_name' => $validated['sender_name'] ?: ($invoice->booking?->customer_name ?? $user->name),
                    'proof_photo' => $proofPath,
                    'status' => 'verified',
                    'verified_by' => $user->id,
                    'verified_at' => now(),
                    'verification_notes' => $validated['notes'] ?: ($isFullSettlement ? 'Pelunasan penuh via menu Pelunasan.' : 'Pembayaran DP / cicilan via menu Pelunasan.'),
                ]);

                $invoice->syncPaidAmountAndStatus();
                $invoice->refresh();

                // Posting otomatis ke Jurnal Akuntansi (Jurnal Umum, Laba Rugi, Neraca)
                app(\App\Services\Accounting\JournalPostingService::class)->postPaymentJournal($payment, $user);

                return $invoice;
            });

            if ($result->isPaid()) {
                return back()->with('success', "Pelunasan penuh berhasil! Tagihan {$result->invoice_number} kini berstatus LUNAS.");
            }

            return back()->with(
                'success',
                'Pembayaran sebesar Rp ' . number_format((float) $validated['amount'], 0, ',', '.') .
                ' berhasil dicatat. Sisa pelunasan: Rp ' . number_format($result->remaining_balance, 0, ',', '.') . '.'
            );
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
