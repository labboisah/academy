<?php

namespace Database\Seeders;

use App\Models\ProgrammeFamily;
use Illuminate\Database\Seeder;

class ProgrammeFamilySeeder extends Seeder
{
    public function run(): void
    {
        $families = [
            ['Web Development', 'WEB-DEV'],
            ['Data Analysis', 'DATA-ANALYSIS'],
            ['Computer Appreciation', 'COMPUTER-APP'],
            ['Computer for Kids', 'COMPUTER-KIDS'],
        ];

        foreach ($families as [$name, $code]) {
            ProgrammeFamily::query()->firstOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'application_fee' => '0.00',
                    'fee_currency' => 'NGN',
                    'status' => 'inactive',
                ],
            );
        }
    }
}
