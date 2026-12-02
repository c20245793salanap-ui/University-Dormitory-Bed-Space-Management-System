<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;

/**
 * Data-only migration (no schema change). The production start script runs
 * `migrate` but never `db:seed`, so the admin account from ADMIN_EMAIL /
 * ADMIN_PASSWORD was never created. This creates or updates that one account.
 * It does nothing when those variables are not set, and touches no other rows.
 */
return new class extends Migration
{
    public function up(): void
    {
        $email = config('app.admin_email');
        $password = config('app.admin_password');

        if (! is_string($email) || trim($email) === '' || ! is_string($password) || $password === '') {
            return;
        }

        $admin = User::updateOrCreate(
            ['email' => strtolower(trim($email))],
            [
                'name' => config('app.admin_name', 'Dormitory Admin'),
                'password' => $password,
            ],
        );

        $admin->forceFill(['is_admin' => true])->save();
    }

    public function down(): void
    {
        // Intentionally empty: never delete a user account on rollback.
    }
};
