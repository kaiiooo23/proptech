<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KostBackendAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_cannot_access_owner_routes(): void
    {
        $tenant = User::factory()->create(['role' => 'tenant']);

        $this->actingAs($tenant)->get(route('owner.rooms.index'))->assertForbidden();
        $this->actingAs($tenant)->post(route('owner.rooms.store'), [])->assertForbidden();
    }

    public function test_tenant_cannot_view_another_tenants_invoice(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $firstTenant = User::factory()->create(['role' => 'tenant']);
        $otherTenant = User::factory()->create(['role' => 'tenant']);
        $property = Property::factory()->create(['owner_id' => $owner->id]);
        $room = Room::factory()->create(['property_id' => $property->id]);
        $tenancy = Tenancy::factory()->create([
            'user_id' => $firstTenant->id,
            'room_id' => $room->id,
            'status' => 'active',
        ]);
        $invoice = Invoice::factory()->create(['tenancy_id' => $tenancy->id]);

        $this->actingAs($otherTenant)->get(route('tenant.invoices.show', $invoice))->assertForbidden();
    }

    public function test_role_cannot_be_changed_through_mass_assignment(): void
    {
        $user = User::query()->create([
            'name' => 'Unsafe Role Attempt',
            'email' => 'role-attempt@example.test',
            'password' => 'test-password',
            'role' => 'owner',
        ]);

        $this->assertSame('tenant', $user->fresh()->role);
        $this->assertFalse($user->isOwner());
    }
}
