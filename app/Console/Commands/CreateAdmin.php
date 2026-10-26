<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Creates a real super-admin on a production installation (demo accounts are
 * only seeded in demo mode). The password is typed in, never defaulted.
 */
class CreateAdmin extends Command
{
    protected $signature = 'nacvs:create-admin {--email= : Admin email} {--name=System Administrator : Display name}';

    protected $description = 'Create a super-admin account with a password you choose';

    public function handle(): int
    {
        $email = $this->option('email') ?: $this->ask('Email');
        $password = $this->secret('Password (at least 12 characters, letters and numbers)');
        $confirm = $this->secret('Confirm password');

        $validator = Validator::make(
            ['email' => $email, 'password' => $password, 'password_confirmation' => $confirm],
            [
                'email'    => ['required', 'email', 'unique:users,email'],
                'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()],
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
            return Command::FAILURE;
        }

        $user = User::create([
            'name'      => $this->option('name'),
            'email'     => $email,
            'password'  => Hash::make($password),
            'is_active' => true,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save(); // not mass-assignable
        $user->assignRole('super-admin');

        $this->info("Super-admin {$email} created.");

        return Command::SUCCESS;
    }
}
