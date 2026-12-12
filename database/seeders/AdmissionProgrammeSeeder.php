<?php

namespace Database\Seeders;

use App\Models\AdmissionProgramme;
use Illuminate\Database\Seeder;

class AdmissionProgrammeSeeder extends Seeder
{
    public function run(): void
    {
        $programmes = [
            ['Certificate in Computer Studies', 'CERT-CS'],
            ['Diploma in Computer Studies', 'DIP-CS'],
            ['Front-end Development', 'FRONTEND'],
            ['Back-end Development', 'BACKEND'],
            ['Full Stack Development', 'FULLSTACK'],
            ['IT + Web Development', 'IT-WEB'],
            ['Information Technology', 'INFORMATION-TECH'],
        ];

        foreach ($programmes as [$name, $code]) {
            AdmissionProgramme::query()->updateOrCreate(
                ['code' => $code],
                ['name' => $name, 'status' => 'active'],
            );
        }
    }
}
