<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class InvoiceController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', Invoice::class);

        return Inertia::render('Tenant/Invoices/Index', [
            'invoices' => Invoice::query()->whereHas('tenancy', fn ($query) => $query->where('user_id', auth()->id()))
                ->with(['payments', 'tenancy.room.property.owner'])->latest('period_month')->paginate(20),
        ]);
    }

    public function show(Invoice $invoice): Response
    {
        Gate::authorize('view', $invoice);

        return Inertia::render('Tenant/Invoices/Show', ['invoice' => $invoice->load(['payments', 'tenancy.user', 'tenancy.room.property.owner'])]);
    }
}
