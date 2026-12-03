<?php

namespace App\Console\Commands;

use App\Models\Property;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

#[Signature('app:setup-kost-owner')]
#[Description('Create the one-time owner account and kost property.')]
class SetupKostOwner extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (User::query()->where('role', 'owner')->exists()) {
            $this->components->error('An owner account already exists.');

            return self::FAILURE;
        }

        $name = $this->components->ask('Owner name');
        $email = strtolower((string) $this->components->ask('Owner email'));
        $phone = $this->components->ask('Owner phone');
        $password = $this->secret('Owner password');
        $propertyName = $this->components->ask('Kost name');
        $address = $this->components->ask('Kost address');

        if (strlen($email) > 255 || ! filter_var($email, FILTER_VALIDATE_EMAIL) || User::query()->where('email', $email)->exists()) {
            $this->components->error('The email is invalid or already registered.');

            return self::FAILURE;
        }

        if (blank($name) || blank($propertyName) || blank($address)
            || mb_strlen((string) $name) > 255
            || mb_strlen((string) $propertyName) > 255
            || mb_strlen((string) $address) > 2000
            || mb_strlen((string) $phone) > 30) {
            $this->components->error('The supplied owner or property details are invalid.');

            return self::FAILURE;
        }

        try {
            validator(['password' => $password], ['password' => ['required', Password::defaults()]])->validate();
        } catch (ValidationException) {
            $this->components->error('The password does not meet the application password requirements.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($name, $email, $phone, $password, $propertyName, $address): void {
            $owner = User::query()->create([
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'password' => $password,
            ]);
            $owner->forceFill(['role' => 'owner', 'email_verified_at' => now()])->save();

            Property::query()->create([
                'owner_id' => $owner->id,
                'name' => $propertyName,
                'address' => $address,
            ]);
        });

        $this->components->info('Owner account and kost property created.');

        return self::SUCCESS;
    }
}
