<?php

namespace App\Http\Controllers\Owner;

use App\Events\KostDataChanged;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Invoice;
use App\Models\Payment;
use App\Notifications\TenantPaymentRecordedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', Payment::class);

        return Inertia::render('Owner/Payments/Index', [
            'payments' => Payment::query()->whereHas('invoice.tenancy.room.property', fn ($query) => $query->where('owner_id', auth()->id()))
                ->with(['invoice.tenancy.user', 'recorder'])->latest('paid_at')->paginate(20),
        ]);
    }

    public function store(StorePaymentRequest $request): RedirectResponse
    {
        Gate::authorize('create', Payment::class);
        $data = $request->validated();

        $payment = DB::transaction(function () use ($request, $data): Payment {
            $invoice = Invoice::query()->with('tenancy.room.property')->lockForUpdate()->findOrFail($data['invoice_id']);
            abort_unless($invoice->tenancy->room->property->isOwnedBy($request->user()), 403);
            abort_if($invoice->status === 'paid', 422, 'Tagihan sudah lunas.');

            $paidAmount = (int) $invoice->payments()->sum('amount');
            $remainingAmount = (int) $invoice->total_amount - $paidAmount;
            abort_if($data['amount'] > $remainingAmount, 422, 'Pembayaran melebihi sisa tagihan.');

            $payment = $invoice->payments()->create([
                ...$data,
                'recorded_by' => $request->user()->id,
            ]);

            $paidAmount += $data['amount'];
            $invoice->update([
                'status' => $paidAmount === (int) $invoice->total_amount ? 'paid' : 'partial',
                'paid_at' => $paidAmount === (int) $invoice->total_amount ? now() : null,
                'payment_method' => $data['payment_method'],
            ]);

            return $payment->load('invoice.tenancy.user');
        });

        $payment->invoice->tenancy->user->notify(new TenantPaymentRecordedNotification($payment));
        KostDataChanged::dispatch('payment', $payment->id, $request->user()->id, $payment->invoice->tenancy->user_id);

        return redirect()->route('owner.invoices.show', $payment->invoice_id)->with('success', 'Pembayaran berhasil dicatat.');
    }
}
