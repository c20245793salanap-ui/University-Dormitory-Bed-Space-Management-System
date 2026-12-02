<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $adminEmail = config('app.admin_email');
        $adminPassword = config('app.admin_password');

        if (is_string($adminEmail) && $adminEmail !== '' && is_string($adminPassword) && $adminPassword !== '') {
            $admin = User::updateOrCreate(
                ['email' => strtolower(trim($adminEmail))],
                [
                    'name' => config('app.admin_name', 'Dormitory Admin'),
                    'password' => $adminPassword,
                ],
            );
            $admin->forceFill(['is_admin' => true])->save();
        }

        $this->call(DormitorySeeder::class);
    }
}
