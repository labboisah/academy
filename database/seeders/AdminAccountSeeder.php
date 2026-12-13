<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AdminAccountSeeder extends Seeder
{
    public function run(): void
    {
        $name = config('academy.admin.name');
        $email = config('academy.admin.email');
        $password = config('academy.admin.password');

        if (! is_string($name)
            || trim($name) === ''
            || mb_strlen($name) > 255
            || ! is_string($email)
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || ! is_string($password)
            || mb_strlen($password) < 8
            || strlen($password) > 72) {
            throw new RuntimeException(
                'Configure ACADEMY_ADMIN_EMAIL and a unique ACADEMY_ADMIN_PASSWORD of at least 8 characters and no more than 72 bytes before seeding.',
            );
        }

        $email = mb_strtolower(trim($email));

        DB::transaction(function () use ($name, $email, $password): void {
            $admin = User::query()->firstOrCreate(
                ['email' => $email],
                [
                    'name' => trim($name),
                    'password' => $password,
                    'status' => 'active',
                    'activated_at' => now(),
                    'email_verified_at' => now(),
                ],
            );

            if ($admin->status !== 'active') {
                throw new RuntimeException(
                    'The configured academy admin account is inactive. Review its status before seeding.',
                );
            }

            $admin->assignRole('Super Admin');
        });
    }
}
