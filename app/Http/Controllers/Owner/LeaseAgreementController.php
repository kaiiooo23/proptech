<?php

namespace App\Http\Controllers\Owner;

use App\Events\KostDataChanged;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLeaseAgreementRequest;
use App\Http\Requests\UpdateLeaseAgreementRequest;
use App\Models\LeaseAgreement;
use App\Models\Tenancy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class LeaseAgreementController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        Gate::authorize('viewAny', LeaseAgreement::class);

        return Inertia::render('Owner/LeaseAgreements/Index', [
            'agreements' => LeaseAgreement::query()->whereHas('tenancy.room.property', fn ($query) => $query->where('owner_id', auth()->id()))
                ->with(['tenancy.user', 'tenancy.room'])->latest()->paginate(20),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        Gate::authorize('create', LeaseAgreement::class);

        return Inertia::render('Owner/LeaseAgreements/Create', [
            'tenancies' => Tenancy::query()->whereHas('room.property', fn ($query) => $query->where('owner_id', auth()->id()))
                ->with(['user', 'room'])->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreLeaseAgreementRequest $request): RedirectResponse
    {
        Gate::authorize('create', LeaseAgreement::class);
        $data = $request->safe()->except('file');
        $tenancy = Tenancy::query()->with('room.property')->findOrFail($data['tenancy_id']);
        abort_unless($tenancy->room->property->isOwnedBy($request->user()), 403);

        if ($request->hasFile('file')) {
            $data['file_path'] = $request->file('file')->store('lease-agreements', 'local');
        }

        $agreement = LeaseAgreement::query()->create($data);
        KostDataChanged::dispatch('lease', $agreement->id, $request->user()->id, $tenancy->user_id);

        return redirect()->route('owner.lease-agreements.show', $agreement)->with('success', 'Draf perjanjian berhasil disimpan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(LeaseAgreement $leaseAgreement): Response
    {
        Gate::authorize('view', $leaseAgreement);

        return Inertia::render('Owner/LeaseAgreements/Show', ['agreement' => $leaseAgreement->load(['tenancy.user', 'tenancy.room'])]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(LeaseAgreement $leaseAgreement): Response
    {
        Gate::authorize('update', $leaseAgreement);

        return Inertia::render('Owner/LeaseAgreements/Edit', ['agreement' => $leaseAgreement]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateLeaseAgreementRequest $request, LeaseAgreement $leaseAgreement): RedirectResponse
    {
        $data = $request->safe()->except('file');
        $oldFilePath = $leaseAgreement->file_path;

        if ($request->hasFile('file')) {
            $data['file_path'] = $request->file('file')->store('lease-agreements', 'local');
        }

        $leaseAgreement->update($data);
        KostDataChanged::dispatch('lease', $leaseAgreement->id, $request->user()->id, $leaseAgreement->tenancy->user_id);

        if ($request->hasFile('file') && $oldFilePath) {
            Storage::disk('local')->delete($oldFilePath);
        }

        return redirect()->route('owner.lease-agreements.show', $leaseAgreement)->with('success', 'Perjanjian berhasil diperbarui.');
    }

    public function download(LeaseAgreement $leaseAgreement): mixed
    {
        Gate::authorize('view', $leaseAgreement);
        abort_unless($leaseAgreement->file_path && Storage::disk('local')->exists($leaseAgreement->file_path), 404);

        return Storage::disk('local')->download($leaseAgreement->file_path, 'perjanjian-sewa.pdf');
    }
}
