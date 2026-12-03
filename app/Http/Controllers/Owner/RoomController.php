<?php

namespace App\Http\Controllers\Owner;

use App\Events\KostDataChanged;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRoomRequest;
use App\Http\Requests\UpdateRoomRequest;
use App\Models\Property;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RoomController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        Gate::authorize('viewAny', Room::class);

        return Inertia::render('Owner/Rooms/Index', [
            'rooms' => Room::query()->whereHas('property', fn ($query) => $query->where('owner_id', auth()->id()))
                ->with('activeTenancy.user')->orderBy('room_number')->paginate(20),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        Gate::authorize('create', Room::class);

        return Inertia::render('Owner/Rooms/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreRoomRequest $request): RedirectResponse
    {
        $property = Property::query()->where('owner_id', $request->user()->id)->firstOrFail();
        $room = $property->rooms()->create($request->validated());
        KostDataChanged::dispatch('room', $room->id, $request->user()->id);

        return redirect()->route('owner.rooms.index')->with('success', 'Kamar berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Room $room): Response
    {
        Gate::authorize('view', $room);

        return Inertia::render('Owner/Rooms/Show', ['room' => $room->load('property', 'tenancies.user')]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Room $room): Response
    {
        Gate::authorize('update', $room);

        return Inertia::render('Owner/Rooms/Edit', ['room' => $room]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateRoomRequest $request, Room $room): RedirectResponse
    {
        $validated = $request->validated();
        DB::transaction(function () use ($room, $validated): void {
            $lockedRoom = Room::query()->lockForUpdate()->findOrFail($room->id);
            if (isset($validated['status']) && $lockedRoom->tenancies()->where('status', 'active')->exists()) {
                throw ValidationException::withMessages([
                    'status' => 'Status kamar tidak dapat diubah selama ada penyewa aktif.',
                ]);
            }

            $lockedRoom->update($validated);
        });
        KostDataChanged::dispatch('room', $room->id, $request->user()->id);

        return redirect()->route('owner.rooms.index')->with('success', 'Data kamar berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Room $room): RedirectResponse
    {
        Gate::authorize('delete', $room);
        $room->delete();
        KostDataChanged::dispatch('room', $room->id, $room->property->owner_id);

        return redirect()->route('owner.rooms.index')->with('success', 'Kamar berhasil dihapus.');
    }
}
