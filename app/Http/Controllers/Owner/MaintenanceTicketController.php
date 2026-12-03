<?php

namespace App\Http\Controllers\Owner;

use App\Events\KostDataChanged;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateMaintenanceTicketRequest;
use App\Models\MaintenanceTicket;
use App\Notifications\TenantMaintenanceTicketUpdatedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class MaintenanceTicketController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', MaintenanceTicket::class);

        return Inertia::render('Owner/MaintenanceTickets/Index', [
            'tickets' => MaintenanceTicket::query()->whereHas('tenancy.room.property', fn ($query) => $query->where('owner_id', auth()->id()))
                ->with(['tenancy.user', 'tenancy.room'])->latest()->paginate(20),
        ]);
    }

    public function show(MaintenanceTicket $maintenanceTicket): Response
    {
        Gate::authorize('view', $maintenanceTicket);

        return Inertia::render('Owner/MaintenanceTickets/Show', ['ticket' => $maintenanceTicket->load(['tenancy.user', 'tenancy.room'])]);
    }

    public function update(UpdateMaintenanceTicketRequest $request, MaintenanceTicket $maintenanceTicket): RedirectResponse
    {
        $data = $request->validated();
        $data['resolved_at'] = $data['status'] === 'resolved' ? now() : null;
        $data['resolved_by'] = $data['status'] === 'resolved' ? $request->user()->id : null;
        $data['assigned_to'] = $request->user()->id;
        $maintenanceTicket->update($data);
        $maintenanceTicket->tenancy->user->notify(new TenantMaintenanceTicketUpdatedNotification($maintenanceTicket));
        KostDataChanged::dispatch('ticket', $maintenanceTicket->id, $request->user()->id, $maintenanceTicket->tenancy->user_id);

        return back()->with('success', 'Komplain berhasil diperbarui.');
    }

    public function photo(MaintenanceTicket $maintenanceTicket): mixed
    {
        Gate::authorize('view', $maintenanceTicket);
        abort_unless($maintenanceTicket->photo_path && Storage::disk('local')->exists($maintenanceTicket->photo_path), 404);

        return Storage::disk('local')->response($maintenanceTicket->photo_path);
    }
}
