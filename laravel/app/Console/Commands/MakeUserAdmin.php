<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('dormitory:make-admin {email : The email address of the existing account}')]
#[Description('Grant administrator access to an existing account')]
class MakeUserAdmin extends Command
{
    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('No account exists with that email address.');

            return self::FAILURE;
        }

        if ($user->isAdmin()) {
            $this->info("{$user->email} already has administrator access.");

            return self::SUCCESS;
        }

        $user->forceFill(['role' => 'admin'])->save();
        $this->info("{$user->email} now has administrator access.");

        return self::SUCCESS;
    }
}
