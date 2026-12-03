<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\LeaseAgreement;
use App\Models\MaintenanceTicket;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TenantWorkspacePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_pages_render_and_include_the_data_their_views_use(): void
    {
        $tenant = User::factory()->create(['role' => 'tenant']);
        $owner = User::factory()->create(['role' => 'owner']);
        $property = Property::factory()->create(['owner_id' => $owner->id]);
        $room = Room::factory()->create(['property_id' => $property->id, 'status' => 'occupied']);
        $tenancy = Tenancy::factory()->create(['user_id' => $tenant->id, 'room_id' => $room->id]);
        $invoice = Invoice::factory()->create(['tenancy_id' => $tenancy->id]);
        $ticket = MaintenanceTicket::factory()->create(['tenancy_id' => $tenancy->id]);
        $agreement = LeaseAgreement::factory()->create(['tenancy_id' => $tenancy->id]);

        $this->actingAs($tenant)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('role', 'tenant')
                ->where('summary.tenancy.room.room_number', $room->room_number)
                ->has('summary.invoices')
                ->has('summary.tickets')
            );

        $this->get(route('tenant.invoices.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tenant/Invoices/Index')
                ->has('invoices.data', 1)
                ->has('invoices.data.0.tenancy.room')
            );

        $this->get(route('tenant.invoices.show', $invoice))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tenant/Invoices/Show')
                ->where('invoice.tenancy.user.name', $tenant->name)
            );

        $this->get(route('tenant.maintenance-tickets.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tenant/MaintenanceTickets/Index')
                ->has('tickets.data', 1)
            );

        $this->get(route('tenant.maintenance-tickets.show', $ticket))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tenant/MaintenanceTickets/Show')
                ->where('ticket.tenancy.user.name', $tenant->name)
            );

        $this->get(route('tenant.lease-agreements.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tenant/LeaseAgreements/Index')
                ->has('agreements.data', 1)
            );

        $this->get(route('tenant.lease-agreements.show', $agreement))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tenant/LeaseAgreements/Show')
                ->where('agreement.tenancy.user.name', $tenant->name)
            );
    }
}
