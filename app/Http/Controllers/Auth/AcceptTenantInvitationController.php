<?php

namespace App\Http\Controllers\Auth;

use App\Events\KostDataChanged;
use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\TenantInvitation;
use App\Models\User;
use App\Notifications\TenancyCreatedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class AcceptTenantInvitationController extends Controller
{
    public function show(TenantInvitation $invitation, string $token): Response
    {
        $this->ensureInvitationIsValid($invitation, $token);

        return Inertia::render('Auth/AcceptInvitation', ['email' => $invitation->email]);
    }

    public function store(Request $request, TenantInvitation $invitation, string $token): RedirectResponse
    {
        $this->ensureInvitationIsValid($invitation, $token);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $tenancy = DB::transaction(function () use ($invitation, $validated): Tenancy {
            $lockedInvitation = TenantInvitation::query()->lockForUpdate()->findOrFail($invitation->id);
            abort_if($lockedInvitation->accepted_at || $lockedInvitation->expires_at->isPast(), 410);
            $room = Room::query()->lockForUpdate()->findOrFail($lockedInvitation->room_id);
            abort_if($room->status !== 'available' || $room->tenancies()->where('status', 'active')->exists(), 409);
            abort_if(User::query()->where('email', $lockedInvitation->email)->exists(), 409);

            $tenant = User::query()->create([
                'name' => $validated['name'],
                'email' => $lockedInvitation->email,
                'phone' => $validated['phone'] ?? null,
                'password' => $validated['password'],
            ]);
            $tenant->forceFill(['role' => 'tenant', 'email_verified_at' => now()])->save();
            $tenancy = $tenant->tenancies()->create([
                'room_id' => $room->id,
                'invited_by' => $lockedInvitation->invited_by,
                'tenant_phone' => $tenant->phone,
                'start_date' => $lockedInvitation->start_date,
                'end_date' => $lockedInvitation->end_date,
                'status' => 'active',
            ]);
            $room->update(['status' => 'occupied']);
            $lockedInvitation->update(['accepted_at' => now()]);

            return $tenancy->load(['user', 'room']);
        });

        Auth::login($tenancy->user);
        $request->session()->regenerate();
        $tenancy->user->notify(new TenancyCreatedNotification($tenancy));
        KostDataChanged::dispatch('tenancy', $tenancy->id, $tenancy->invited_by, $tenancy->user_id);
        KostDataChanged::dispatch('invitation', $invitation->id, $tenancy->invited_by);

        return redirect()->route('dashboard')->with('success', 'Akun penyewa berhasil dibuat dan kamar telah dicatat.');
    }

    private function ensureInvitationIsValid(TenantInvitation $invitation, string $token): void
    {
        abort_if(
            $invitation->accepted_at !== null
                || $invitation->expires_at->isPast()
                || ! hash_equals($invitation->token_hash, hash('sha256', $token)),
            404,
        );
    }
}
