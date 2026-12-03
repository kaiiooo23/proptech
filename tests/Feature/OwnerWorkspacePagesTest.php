<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\MaintenanceTicket;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\TenantInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OwnerWorkspacePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_resource_routes_render_the_matching_inertia_pages(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $tenant = User::factory()->create(['role' => 'tenant']);
        $property = Property::factory()->create(['owner_id' => $owner->id]);
        $room = Room::factory()->create(['property_id' => $property->id]);
        $tenancy = Tenancy::factory()->create([
            'user_id' => $tenant->id,
            'room_id' => $room->id,
        ]);
        $invoice = Invoice::factory()->create(['tenancy_id' => $tenancy->id]);
        $ticket = MaintenanceTicket::factory()->create(['tenancy_id' => $tenancy->id]);
        $invitation = TenantInvitation::query()->create([
            'invited_by' => $owner->id,
            'room_id' => $room->id,
            'email' => 'next-tenant@example.test',
            'token_hash' => hash('sha256', 'test-token'),
            'start_date' => today(),
            'expires_at' => now()->addDay(),
        ]);

        $this->actingAs($owner);

        $routes = [
            [route('owner.rooms.index'), 'Owner/Rooms/Index'],
            [route('owner.rooms.create'), 'Owner/Rooms/Create'],
            [route('owner.rooms.show', $room), 'Owner/Rooms/Show'],
            [route('owner.rooms.edit', $room), 'Owner/Rooms/Edit'],
            [route('owner.tenancies.index'), 'Owner/Tenancies/Index'],
            [route('owner.tenancies.create'), 'Owner/Tenancies/Create'],
            [route('owner.tenancies.show', $tenancy), 'Owner/Tenancies/Show'],
            [route('owner.tenancies.edit', $tenancy), 'Owner/Tenancies/Edit'],
            [route('owner.invoices.index'), 'Owner/Invoices/Index'],
            [route('owner.invoices.create'), 'Owner/Invoices/Create'],
            [route('owner.invoices.show', $invoice), 'Owner/Invoices/Show'],
            [route('owner.invoices.edit', $invoice), 'Owner/Invoices/Edit'],
            [route('owner.maintenance-tickets.index'), 'Owner/MaintenanceTickets/Index'],
            [route('owner.maintenance-tickets.show', $ticket), 'Owner/MaintenanceTickets/Show'],
            [route('owner.tenant-invitations.index'), 'Owner/TenantInvitations/Index'],
            [route('owner.tenant-invitations.create'), 'Owner/TenantInvitations/Create'],
        ];

        foreach ($routes as [$url, $component]) {
            $this->get($url)->assertInertia(fn (Assert $page) => $page->component($component));
        }

        $this->assertDatabaseHas('tenant_invitations', ['id' => $invitation->id]);
    }
}
