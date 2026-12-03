<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\LeaseAgreement;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class LeaseAgreementController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', LeaseAgreement::class);

        return Inertia::render('Tenant/LeaseAgreements/Index', [
            'agreements' => LeaseAgreement::query()->whereHas('tenancy', fn ($query) => $query->where('user_id', auth()->id()))
                ->with('tenancy.room.property')->latest()->paginate(20),
        ]);
    }

    public function show(LeaseAgreement $leaseAgreement): Response
    {
        Gate::authorize('view', $leaseAgreement);

        return Inertia::render('Tenant/LeaseAgreements/Show', ['agreement' => $leaseAgreement->load('tenancy.user', 'tenancy.room.property')]);
    }

    public function download(LeaseAgreement $leaseAgreement): mixed
    {
        Gate::authorize('view', $leaseAgreement);
        abort_unless($leaseAgreement->file_path && Storage::disk('local')->exists($leaseAgreement->file_path), 404);

        return Storage::disk('local')->download($leaseAgreement->file_path, 'perjanjian-sewa.pdf');
    }
}
