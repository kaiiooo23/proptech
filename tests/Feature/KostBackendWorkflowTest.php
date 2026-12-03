<?php

namespace Tests\Feature;

use App\Events\KostDataChanged;
use App\Models\Invoice;
use App\Models\LeaseAgreement;
use App\Models\MaintenanceTicket;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tenancy;
use App\Models\TenantInvitation;
use App\Models\User;
use App\Notifications\InvoiceCreatedNotification;
use App\Notifications\MaintenanceTicketCreatedNotification;
use App\Notifications\TenancyCreatedNotification;
use App\Notifications\TenantMaintenanceTicketUpdatedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class KostBackendWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_record_tenancy_and_the_room_becomes_occupied(): void
    {
        Event::fake([KostDataChanged::class]);
        Notification::fake();
        $owner = User::factory()->create(['role' => 'owner']);
        $tenant = User::factory()->create(['role' => 'tenant']);
        $property = Property::factory()->create(['owner_id' => $owner->id]);
        $room = Room::factory()->create(['property_id' => $property->id]);

        $response = $this->actingAs($owner)->post(route('owner.tenancies.store'), [
            'room_id' => $room->id,
            'user_id' => $tenant->id,
            'start_date' => now()->toDateString(),
        ]);

        $response->assertRedirect(route('owner.tenancies.index'));
        $this->assertDatabaseHas('rooms', ['id' => $room->id, 'status' => 'occupied']);
        $this->assertDatabaseHas('tenancies', ['room_id' => $room->id, 'user_id' => $tenant->id, 'status' => 'active']);
        Notification::assertSentTo($tenant, TenancyCreatedNotification::class);
        Event::assertDispatched(KostDataChanged::class, fn (KostDataChanged $event): bool => $event->entityType === 'tenancy'
            && $event->ownerId === $owner->id
            && $event->tenantId === $tenant->id);
    }

    public function test_owner_can_check_in_a_new_tenant_without_an_existing_account(): void
    {
        Notification::fake();
        $owner = User::factory()->create(['role' => 'owner']);
        $property = Property::factory()->create(['owner_id' => $owner->id]);
        $room = Room::factory()->create(['property_id' => $property->id]);

        $response = $this->actingAs($owner)->post(route('owner.tenancies.store'), [
            'room_id' => $room->id,
            'tenant_name' => 'Penghuni Baru',
            'tenant_email' => 'penghuni.baru@example.test',
            'tenant_phone' => '081234567890',
            'start_date' => now()->toDateString(),
        ]);

        $response->assertRedirect(route('owner.tenancies.index'));

        $tenant = User::query()->where('email', 'penghuni.baru@example.test')->firstOrFail();
        $this->assertSame('tenant', $tenant->role);
        $this->assertNotNull($tenant->email_verified_at);
        $this->assertDatabaseHas('tenancies', [
            'user_id' => $tenant->id,
            'room_id' => $room->id,
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('rooms', ['id' => $room->id, 'status' => 'occupied']);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => 'penghuni.baru@example.test']);
    }

    public function test_owner_can_create_a_room_for_their_kost(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $property = Property::factory()->create(['owner_id' => $owner->id]);

        $response = $this->actingAs($owner)->post(route('owner.rooms.store'), [
            'room_number' => 'R-101',
            'type' => 'Standard',
            'monthly_price' => 1250000,
        ]);

        $response->assertRedirect(route('owner.rooms.index'));
        $this->get(route('owner.rooms.index'))
            ->assertInertia(fn (Assert $page) => $page->where('flash.success', 'Kamar berhasil ditambahkan.'));

        $this->assertDatabaseHas('rooms', [
            'property_id' => $property->id,
            'room_number' => 'R-101',
            'monthly_price' => 1250000,
            'status' => 'available',
        ]);
    }

    public function test_room_type_is_limited_to_standard_or_deluxe(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        Property::factory()->create(['owner_id' => $owner->id]);

        $this->actingAs($owner)->post(route('owner.rooms.store'), [
            'room_number' => 'R-102',
            'type' => 'Suite',
            'monthly_price' => 1500000,
        ])->assertSessionHasErrors('type');

        $this->assertDatabaseMissing('rooms', ['room_number' => 'R-102']);
    }

    public function test_owner_dashboard_includes_the_attention_queue_and_summary(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $tenant = User::factory()->create(['role' => 'tenant']);
        $property = Property::factory()->create(['owner_id' => $owner->id]);
        $room = Room::factory()->create(['property_id' => $property->id, 'status' => 'occupied']);
        $tenancy = Tenancy::factory()->create([
            'user_id' => $tenant->id,
            'room_id' => $room->id,
            'status' => 'active',
        ]);
        $invoice = Invoice::factory()->create([
            'tenancy_id' => $tenancy->id,
            'due_date' => now()->subDay()->toDateString(),
        ]);
        $ticket = MaintenanceTicket::factory()->create([
            'tenancy_id' => $tenancy->id,
            'urgency_level' => 'urgent',
        ]);

        $this->actingAs($owner)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('role', 'owner')
                ->has('summary.rooms')
                ->has('attentionItems', 2)
                ->where('attentionItems.0.kind', 'ticket')
                ->where('attentionItems.0.recordId', $ticket->id)
                ->where('attentionItems.1.kind', 'invoice')
                ->where('attentionItems.1.recordId', $invoice->id)
                ->has('recentActivity')
            );
    }

    public function test_owner_can_create_one_invoice_per_tenancy_month(): void
    {
        Event::fake([KostDataChanged::class]);
        Notification::fake();
        $owner = User::factory()->create(['role' => 'owner']);
        $tenant = User::factory()->create(['role' => 'tenant']);
        $property = Property::factory()->create(['owner_id' => $owner->id]);
        $room = Room::factory()->create(['property_id' => $property->id]);
        $tenancy = Tenancy::factory()->create(['user_id' => $tenant->id, 'room_id' => $room->id]);
        $period = now()->format('Y-m');

        $payload = [
            'tenancy_id' => $tenancy->id,
            'period_month' => $period,
            'room_fee' => 1250000,
            'utility_fee' => 80000,
            'due_date' => now()->toDateString(),
        ];

        $this->actingAs($owner)->post(route('owner.invoices.store'), $payload)
            ->assertRedirect(route('owner.invoices.index'));

        $this->assertDatabaseHas('invoices', [
            'tenancy_id' => $tenancy->id,
            'period_month' => $period.'-01',
            'total_amount' => 1330000,
            'status' => 'unpaid',
        ]);

        $this->post(route('owner.invoices.store'), $payload)->assertUnprocessable();
        $this->assertDatabaseCount('invoices', 1);
        Notification::assertSentTo($tenant, InvoiceCreatedNotification::class);
        Event::assertDispatched(KostDataChanged::class, fn (KostDataChanged $event): bool => $event->entityType === 'invoice'
            && $event->ownerId === $owner->id
            && $event->tenantId === $tenant->id);
    }

    public function test_owner_can_create_a_lease_agreement_and_tenant_can_view_it(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $tenant = User::factory()->create(['role' => 'tenant']);
        $property = Property::factory()->create(['owner_id' => $owner->id]);
        $room = Room::factory()->create(['property_id' => $property->id]);
        $tenancy = Tenancy::factory()->create(['user_id' => $tenant->id, 'room_id' => $room->id]);

        $this->actingAs($owner)->post(route('owner.lease-agreements.store'), [
            'tenancy_id' => $tenancy->id,
            'rules_json' => ['no_smoking' => true, 'quiet_hours' => false],
            'generated_clause' => 'Penyewa wajib menjaga kebersihan kamar.',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addYear()->toDateString(),
        ])->assertRedirect();

        $agreement = LeaseAgreement::query()->firstOrFail();
        $this->actingAs($tenant)->get(route('tenant.lease-agreements.show', $agreement))->assertOk();
        $this->assertSame(['no_smoking' => true, 'quiet_hours' => false], $agreement->rules_json);
    }

    public function test_owner_can_record_partial_payments_without_overpaying(): void
    {
        Event::fake([KostDataChanged::class]);
        $owner = User::factory()->create(['role' => 'owner']);
        $tenant = User::factory()->create(['role' => 'tenant']);
        $property = Property::factory()->create(['owner_id' => $owner->id]);
        $room = Room::factory()->create(['property_id' => $property->id]);
        $tenancy = Tenancy::factory()->create(['user_id' => $tenant->id, 'room_id' => $room->id]);
        $invoice = Invoice::factory()->create([
            'tenancy_id' => $tenancy->id,
            'room_fee' => 1000000,
            'utility_fee' => 0,
        ]);

        $this->actingAs($owner)->post(route('owner.payments.store'), [
            'invoice_id' => $invoice->id,
            'amount' => 400000,
            'payment_method' => 'cash',
            'paid_at' => now()->toDateTimeString(),
        ])->assertRedirect(route('owner.invoices.show', $invoice));

        $this->assertDatabaseHas('invoices', ['id' => $invoice->id, 'status' => 'partial']);

        $this->actingAs($owner)->post(route('owner.payments.store'), [
            'invoice_id' => $invoice->id,
            'amount' => 600001,
            'payment_method' => 'cash',
            'paid_at' => now()->toDateTimeString(),
        ])->assertUnprocessable();

        $this->actingAs($owner)->post(route('owner.payments.store'), [
            'invoice_id' => $invoice->id,
            'amount' => 600000,
            'payment_method' => 'bank_transfer',
            'paid_at' => now()->toDateTimeString(),
        ])->assertRedirect(route('owner.invoices.show', $invoice));

        $this->assertDatabaseHas('invoices', ['id' => $invoice->id, 'status' => 'paid']);
        Event::assertDispatchedTimes(KostDataChanged::class, 2);
        Event::assertDispatched(KostDataChanged::class, fn (KostDataChanged $event): bool => $event->entityType === 'payment'
            && $event->ownerId === $owner->id
            && $event->tenantId === $tenant->id);
    }

    public function test_tenant_can_submit_a_private_maintenance_photo(): void
    {
        Event::fake([KostDataChanged::class]);
        Notification::fake();
        Storage::fake('local');
        $owner = User::factory()->create(['role' => 'owner']);
        $tenant = User::factory()->create(['role' => 'tenant']);
        $property = Property::factory()->create(['owner_id' => $owner->id]);
        $room = Room::factory()->create(['property_id' => $property->id, 'status' => 'occupied']);
        $tenancy = Tenancy::factory()->create(['user_id' => $tenant->id, 'room_id' => $room->id]);

        $response = $this->actingAs($tenant)->post(route('tenant.maintenance-tickets.store'), [
            'description' => 'Air keran di kamar mandi bocor sejak pagi.',
            'urgency_level' => 'normal',
            'photo' => UploadedFile::fake()->image('leak.jpg'),
        ]);

        $response->assertRedirect(route('tenant.maintenance-tickets.index'));
        $ticket = MaintenanceTicket::query()->where('tenancy_id', $tenancy->id)->firstOrFail();
        Storage::disk('local')->assertExists($ticket->photo_path);
        Notification::assertSentTo($owner, MaintenanceTicketCreatedNotification::class);

        $this->actingAs($owner)->patch(route('owner.maintenance-tickets.update', $ticket), [
            'status' => 'in_progress',
            'urgency_level' => 'normal',
            'resolution_notes' => 'Teknisi sudah dijadwalkan.',
        ]);

        $this->assertDatabaseHas('maintenance_tickets', ['id' => $ticket->id, 'status' => 'in_progress']);
        Notification::assertSentTo($tenant, TenantMaintenanceTicketUpdatedNotification::class);
        Event::assertDispatchedTimes(KostDataChanged::class, 2);
        Event::assertDispatched(KostDataChanged::class, fn (KostDataChanged $event): bool => $event->entityType === 'ticket'
            && $event->ownerId === $owner->id
            && $event->tenantId === $tenant->id);
    }

    public function test_signed_invitation_creates_a_tenant_and_active_tenancy_once(): void
    {
        $this->withoutVite();
        Notification::fake();
        $owner = User::factory()->create(['role' => 'owner']);
        $property = Property::factory()->create(['owner_id' => $owner->id]);
        $room = Room::factory()->create(['property_id' => $property->id]);
        $token = str()->random(64);
        $invitation = TenantInvitation::query()->create([
            'invited_by' => $owner->id,
            'room_id' => $room->id,
            'email' => 'invited@example.test',
            'token_hash' => hash('sha256', $token),
            'start_date' => now()->toDateString(),
            'expires_at' => now()->addDay(),
        ]);
        $url = URL::temporarySignedRoute('tenant-invitations.accept', now()->addDay(), [
            'invitation' => $invitation->id,
            'token' => $token,
        ]);

        $this->get($url)->assertOk();
        $this->post($url, [
            'name' => 'Invited Tenant',
            'password' => 'long-secure-password',
            'password_confirmation' => 'long-secure-password',
        ])->assertRedirect(route('dashboard'));

        $tenant = User::query()->where('email', 'invited@example.test')->firstOrFail();
        $this->assertSame('tenant', $tenant->role);
        $this->assertDatabaseHas('tenancies', ['user_id' => $tenant->id, 'room_id' => $room->id, 'status' => 'active']);
        $this->assertDatabaseHas('rooms', ['id' => $room->id, 'status' => 'occupied']);

        $this->post($url, [
            'name' => 'Second Attempt',
            'password' => 'long-secure-password',
            'password_confirmation' => 'long-secure-password',
        ])->assertNotFound();

        $this->assertDatabaseCount('tenancies', 1);
    }
}
