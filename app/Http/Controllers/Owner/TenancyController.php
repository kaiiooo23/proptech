<?php

namespace App\Http\Controllers\Owner;

use App\Events\KostDataChanged;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTenancyRequest;
use App\Http\Requests\UpdateTenancyRequest;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\User;
use App\Notifications\TenancyCreatedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class TenancyController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        Gate::authorize('viewAny', Tenancy::class);

        return Inertia::render('Owner/Tenancies/Index', [
            'tenancies' => Tenancy::query()->whereHas('room.property', fn ($query) => $query->where('owner_id', auth()->id()))
                ->with(['user', 'room'])->latest('start_date')->paginate(20),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        Gate::authorize('create', Tenancy::class);

        return Inertia::render('Owner/Tenancies/Create', [
            'rooms' => Room::query()->whereIn('property_id', auth()->user()->properties()->select('id'))->where('status', 'available')->get(),
            'tenants' => User::query()->where('role', 'tenant')
                ->whereDoesntHave('tenancies', fn ($query) => $query->where('status', 'active'))
                ->orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreTenancyRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $result = DB::transaction(function () use ($request, $data): array {
            $room = Room::query()->whereIn('property_id', $request->user()->properties()->select('id'))
                ->lockForUpdate()->findOrFail($data['room_id']);

            abort_unless($room->status === 'available' && ! $room->tenancies()->where('status', 'active')->exists(), 409);

            $needsPasswordReset = blank($data['user_id'] ?? null);
            if ($needsPasswordReset) {
                $tenant = User::query()->create([
                    'name' => $data['tenant_name'],
                    'email' => $data['tenant_email'],
                    'phone' => $data['tenant_phone'] ?? null,
                    'password' => Str::random(64),
                ]);
                $tenant->forceFill(['role' => 'tenant', 'email_verified_at' => now()])->save();
            } else {
                $tenant = User::query()->where('role', 'tenant')->lockForUpdate()->findOrFail($data['user_id']);
            }

            abort_if($tenant->tenancies()->where('status', 'active')->exists(), 409, 'Penyewa sudah memiliki kamar aktif.');

            $tenancy = Tenancy::query()->create([
                'user_id' => $tenant->id,
                'room_id' => $room->id,
                'invited_by' => $request->user()->id,
                'tenant_phone' => $tenant->phone,
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'] ?? null,
                'status' => 'active',
            ]);

            $room->update(['status' => 'occupied']);

            return [
                'tenancy' => $tenancy->load(['user', 'room']),
                'needsPasswordReset' => $needsPasswordReset,
            ];
        });

        /** @var Tenancy $tenancy */
        $tenancy = $result['tenancy'];

        if ($result['needsPasswordReset']) {
            Password::sendResetLink(['email' => $tenancy->user->email]);
        }

        $tenancy->user->notify(new TenancyCreatedNotification($tenancy));
        KostDataChanged::dispatch('tenancy', $tenancy->id, $request->user()->id, $tenancy->user_id);

        return redirect()->route('owner.tenancies.index')->with('success', 'Penyewaan berhasil dicatat.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Tenancy $tenancy): Response
    {
        Gate::authorize('view', $tenancy);

        return Inertia::render('Owner/Tenancies/Show', ['tenancy' => $tenancy->load(['user', 'room', 'invoices.payments', 'maintenanceTickets'])]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Tenancy $tenancy): Response
    {
        Gate::authorize('update', $tenancy);

        return Inertia::render('Owner/Tenancies/Edit', ['tenancy' => $tenancy->load(['user', 'room'])]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateTenancyRequest $request, Tenancy $tenancy): RedirectResponse
    {
        DB::transaction(function () use ($request, $tenancy): void {
            $lockedTenancy = Tenancy::query()->lockForUpdate()->findOrFail($tenancy->id);
            $lockedRoom = Room::query()->lockForUpdate()->findOrFail($lockedTenancy->room_id);
            User::query()->lockForUpdate()->findOrFail($lockedTenancy->user_id);
            $newStatus = $request->validated('status');
            $endDate = $request->validated('end_date');

            $endDate ??= now()->toDateString();
            abort_if($endDate > now()->toDateString(), 422, 'Tanggal akhir sewa tidak boleh di masa depan.');
            $lockedTenancy->update(['status' => $newStatus, 'end_date' => $endDate]);
            $lockedRoom->update(['status' => 'available']);
        });
        KostDataChanged::dispatch('tenancy', $tenancy->id, $request->user()->id, $tenancy->user_id);

        return redirect()->route('owner.tenancies.index')->with('success', 'Status penyewaan berhasil diperbarui.');
    }
}
