<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminAccountSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAccountSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_a_super_admin_and_does_not_reset_its_password(): void
    {
        Config::set('academy.admin', [
            'name' => 'Academy Administrator',
            'email' => 'admin@kebca.kernelbridge.ng',
            'password' => '12345678',
        ]);

        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('email', 'admin@kebca.kernelbridge.ng')->firstOrFail();
        $admin->update(['password' => 'New-Secure-Passphrase-829']);

        $this->seed(DatabaseSeeder::class);

        $admin->refresh();
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('programme_families', 4);
        $this->assertTrue($admin->hasRole('Super Admin'));
        $this->assertTrue(Hash::check('New-Secure-Passphrase-829', $admin->password));
    }

    public function test_seeder_rejects_passwords_shorter_than_eight_characters(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Config::set('academy.admin', [
            'name' => 'Academy Administrator',
            'email' => 'admin@kebca.kernelbridge.ng',
            'password' => '1234567',
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Configure ACADEMY_ADMIN_EMAIL');

        $this->seed(AdminAccountSeeder::class);
    }
}
