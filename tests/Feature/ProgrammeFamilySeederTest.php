<?php

namespace Tests\Feature;

use App\Models\ProgrammeFamily;
use Database\Seeders\ProgrammeFamilySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgrammeFamilySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_unpriced_families_once_and_preserves_admin_pricing(): void
    {
        $this->seed(ProgrammeFamilySeeder::class);

        $this->assertDatabaseCount('programme_families', 4);
        $this->assertDatabaseHas('programme_families', [
            'name' => 'Web Development',
            'code' => 'WEB-DEV',
            'application_fee' => '0.00',
            'fee_currency' => 'NGN',
            'status' => 'inactive',
        ]);
        $this->assertDatabaseHas('programme_families', [
            'name' => 'Data Analysis',
            'code' => 'DATA-ANALYSIS',
        ]);
        $this->assertDatabaseHas('programme_families', [
            'name' => 'Computer Appreciation',
            'code' => 'COMPUTER-APP',
        ]);
        $this->assertDatabaseHas('programme_families', [
            'name' => 'Computer for Kids',
            'code' => 'COMPUTER-KIDS',
        ]);

        ProgrammeFamily::query()->where('code', 'WEB-DEV')->update([
            'application_fee' => '7500.00',
            'status' => 'active',
        ]);

        $this->seed(ProgrammeFamilySeeder::class);

        $this->assertDatabaseCount('programme_families', 4);
        $family = ProgrammeFamily::query()->where('code', 'WEB-DEV')->firstOrFail();
        $this->assertSame('7500.00', $family->application_fee);
        $this->assertSame('active', $family->status);
    }
}
