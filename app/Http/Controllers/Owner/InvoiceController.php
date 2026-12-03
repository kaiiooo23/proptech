<?php

namespace App\Http\Controllers\Owner;

use App\Events\KostDataChanged;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\UpdateInvoiceRequest;
use App\Models\Invoice;
use App\Models\Tenancy;
use App\Notifications\InvoiceCreatedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class InvoiceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        Gate::authorize('viewAny', Invoice::class);

        return Inertia::render('Owner/Invoices/Index', [
            'invoices' => Invoice::query()->whereHas('tenancy.room.property', fn ($query) => $query->where('owner_id', auth()->id()))
                ->with(['tenancy.user', 'tenancy.room', 'payments'])->latest('period_month')->paginate(20),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        Gate::authorize('create', Invoice::class);

        return Inertia::render('Owner/Invoices/Create', [
            'tenancies' => Tenancy::query()->whereHas('room.property', fn ($query) => $query->where('owner_id', auth()->id()))
                ->with(['user', 'room'])->where('status', 'active')->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreInvoiceRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $invoice = DB::transaction(function () use ($data, $request): Invoice {
            $tenancy = Tenancy::query()->with(['user', 'room.property'])->lockForUpdate()->findOrFail($data['tenancy_id']);
            abort_unless($tenancy->room->property->isOwnedBy($request->user()), 403);
            abort_if($tenancy->status !== 'active', 422, 'Tagihan hanya dapat dibuat untuk sewa aktif.');
            abort_if($tenancy->start_date->format('Y-m') > $data['period_month'], 422, 'Periode tagihan lebih awal dari masa sewa.');
            abort_if($tenancy->end_date && $tenancy->end_date->format('Y-m') < $data['period_month'], 422, 'Periode tagihan setelah masa sewa berakhir.');
            abort_if($tenancy->invoices()->where('period_month', $data['period_month'].'-01')->exists(), 422, 'Tagihan untuk periode ini sudah ada.');

            return $tenancy->invoices()->create([
                'created_by' => $request->user()->id,
                'period_month' => $data['period_month'].'-01',
                'room_fee' => $data['room_fee'],
                'utility_fee' => $data['utility_fee'] ?? 0,
                'due_date' => $data['due_date'],
                'status' => 'unpaid',
            ])->load('tenancy.user');
        });

        $invoice->tenancy->user->notify(new InvoiceCreatedNotification($invoice));
        KostDataChanged::dispatch('invoice', $invoice->id, $request->user()->id, $invoice->tenancy->user_id);

        return redirect()->route('owner.invoices.index')->with('success', 'Tagihan berhasil dibuat.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Invoice $invoice): Response
    {
        Gate::authorize('view', $invoice);

        return Inertia::render('Owner/Invoices/Show', ['invoice' => $invoice->load(['tenancy.user', 'tenancy.room', 'payments.recorder'])]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Invoice $invoice): Response
    {
        Gate::authorize('update', $invoice);

        return Inertia::render('Owner/Invoices/Edit', ['invoice' => $invoice]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateInvoiceRequest $request, Invoice $invoice): RedirectResponse
    {
        DB::transaction(function () use ($request, $invoice): void {
            $lockedInvoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            abort_if($lockedInvoice->payments()->exists(), 409, 'Tagihan yang sudah memiliki pembayaran tidak dapat diubah.');
            $lockedInvoice->update($request->validated());
        });
        KostDataChanged::dispatch('invoice', $invoice->id, $request->user()->id, $invoice->tenancy->user_id);

        return redirect()->route('owner.invoices.show', $invoice)->with('success', 'Tagihan berhasil diperbarui.');
    }
}
