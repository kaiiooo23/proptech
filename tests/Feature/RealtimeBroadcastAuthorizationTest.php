<?php

namespace Tests\Feature;

use App\Events\KostDataChanged;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Tests\TestCase;

class RealtimeBroadcastAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_and_tenant_can_only_authorize_their_own_private_channels(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $tenant = User::factory()->create(['role' => 'tenant']);
        $otherTenant = User::factory()->create(['role' => 'tenant']);
        $channels = Broadcast::getChannels();

        $this->assertTrue($channels->get('owners.{ownerId}')($owner, $owner->id));
        $this->assertFalse($channels->get('owners.{ownerId}')($tenant, $owner->id));
        $this->assertTrue($channels->get('tenants.{tenantId}')($tenant, $tenant->id));
        $this->assertFalse($channels->get('tenants.{tenantId}')($otherTenant, $tenant->id));
        $this->assertFalse($channels->get('tenants.{tenantId}')($owner, $tenant->id));
    }

    public function test_kost_change_event_contains_only_private_recipient_channels_and_minimal_payload(): void
    {
        $event = new KostDataChanged('invoice', 42, 7, 12);

        $this->assertSame(
            ['private-owners.7', 'private-tenants.12'],
            array_map(fn ($channel): string => $channel->name, $event->broadcastOn()),
        );
        $this->assertSame(['entityType' => 'invoice', 'recordId' => 42], $event->broadcastWith());
    }
}
