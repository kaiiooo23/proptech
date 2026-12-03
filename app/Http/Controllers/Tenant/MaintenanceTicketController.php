<?php

namespace App\Http\Controllers\Tenant;

use App\Events\KostDataChanged;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMaintenanceTicketRequest;
use App\Models\MaintenanceTicket;
use App\Notifications\MaintenanceTicketCreatedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class MaintenanceTicketController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        Gate::authorize('viewAny', MaintenanceTicket::class);

        return Inertia::render('Tenant/MaintenanceTickets/Index', [
            'tickets' => MaintenanceTicket::query()->whereHas('tenancy', fn ($query) => $query->where('user_id', auth()->id()))
                ->with('tenancy.room.property.owner')->latest()->paginate(20),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        Gate::authorize('create', MaintenanceTicket::class);

        return Inertia::render('Tenant/MaintenanceTickets/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreMaintenanceTicketRequest $request): RedirectResponse
    {
        $tenancy = $request->user()->tenancies()->where('status', 'active')->with('room.property.owner')->firstOrFail();
        $data = $request->safe()->except('photo');

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('maintenance-tickets', 'local');
        }

        $ticket = $tenancy->maintenanceTickets()->create($data);
        $tenancy->room->property->owner->notify(new MaintenanceTicketCreatedNotification($ticket->load('tenancy.user', 'tenancy.room')));
        KostDataChanged::dispatch('ticket', $ticket->id, $tenancy->room->property->owner_id, $tenancy->user_id);

        return redirect()->route('tenant.maintenance-tickets.index')->with('success', 'Komplain berhasil dikirim.');
    }

    /**
     * Display the specified resource.
     */
    public function show(MaintenanceTicket $maintenanceTicket): Response
    {
        Gate::authorize('view', $maintenanceTicket);

        return Inertia::render('Tenant/MaintenanceTickets/Show', ['ticket' => $maintenanceTicket->load('tenancy.user', 'tenancy.room.property.owner')]);
    }

    public function photo(MaintenanceTicket $maintenanceTicket): mixed
    {
        Gate::authorize('view', $maintenanceTicket);
        abort_unless($maintenanceTicket->photo_path && Storage::disk('local')->exists($maintenanceTicket->photo_path), 404);

        return Storage::disk('local')->response($maintenanceTicket->photo_path);
    }
}
