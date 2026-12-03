<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SetupKostOwnerCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_owner_and_property_with_a_hidden_password_prompt(): void
    {
        $this->artisan('app:setup-kost-owner')
            ->expectsQuestion('Owner name', 'Admin Kost')
            ->expectsQuestion('Owner email', 'admin@example.test')
            ->expectsQuestion('Owner phone', '081234567890')
            ->expectsQuestion('Owner password', 'A-very-secure-password-2026!')
            ->expectsQuestion('Kost name', 'Kost Melati')
            ->expectsQuestion('Kost address', 'Jl. Melati No. 1')
            ->expectsOutputToContain('Owner account and kost property created.')
            ->assertSuccessful();

        $owner = User::query()->where('email', 'admin@example.test')->firstOrFail();

        $this->assertSame('owner', $owner->role);
        $this->assertNotNull($owner->email_verified_at);
        $this->assertTrue(password_verify('A-very-secure-password-2026!', $owner->password));
        $this->assertDatabaseHas('properties', [
            'owner_id' => $owner->id,
            'name' => 'Kost Melati',
            'address' => 'Jl. Melati No. 1',
        ]);
    }

    public function test_command_refuses_to_create_a_second_owner(): void
    {
        $owner = User::factory()->create();
        $owner->forceFill(['role' => 'owner'])->save();
        Property::factory()->create(['owner_id' => $owner->id]);

        $this->artisan('app:setup-kost-owner')
            ->expectsOutputToContain('An owner account already exists.')
            ->assertFailed();

        $this->assertDatabaseCount('users', 1);
    }
}
