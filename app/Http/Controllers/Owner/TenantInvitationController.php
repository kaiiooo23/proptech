<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTenantInvitationRequest;
use App\Models\Room;
use App\Models\TenantInvitation;
use App\Notifications\TenantInvitationNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class TenantInvitationController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', TenantInvitation::class);

        return Inertia::render('Owner/TenantInvitations/Index', [
            'invitations' => TenantInvitation::query()->where('invited_by', auth()->id())->with('room')->latest()->paginate(20),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', TenantInvitation::class);

        return Inertia::render('Owner/TenantInvitations/Create', [
            'rooms' => Room::query()->whereIn('property_id', auth()->user()->properties()->select('id'))->where('status', 'available')->get(),
        ]);
    }

    public function store(StoreTenantInvitationRequest $request): RedirectResponse
    {
        Gate::authorize('create', TenantInvitation::class);
        $token = Str::random(64);
        $data = $request->validated();
        $invitation = TenantInvitation::query()->create([
            'invited_by' => $request->user()->id,
            'room_id' => $data['room_id'],
            'email' => $data['email'],
            'token_hash' => hash('sha256', $token),
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'] ?? null,
            'expires_at' => now()->addHours(48),
        ]);
        $url = URL::temporarySignedRoute(
            'tenant-invitations.accept',
            $invitation->expires_at,
            ['invitation' => $invitation->id, 'token' => $token],
        );

        Notification::route('mail', $invitation->email)->notify(new TenantInvitationNotification($url));

        return redirect()->route('owner.tenant-invitations.index')->with('success', 'Undangan berhasil dikirim.');
    }
}
