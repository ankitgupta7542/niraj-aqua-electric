<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

#[Signature('app:create-admin
    {--name= : Full name of the owner}
    {--email= : Login email}
    {--password= : Login password (at least 8 characters)}
    {--if-none : Do nothing when an admin account already exists (used on server start)}')]
#[Description('Create the shop owner (admin) account, e.g. the first login on a new live server')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        if ($this->option('if-none') && User::where('role', 'admin')->exists()) {
            $this->info('An admin account already exists. Nothing to do.');

            return self::SUCCESS;
        }

        $data = [
            'name' => $this->option('name') ?: $this->ask('Name'),
            'email' => $this->option('email') ?: $this->ask('Email'),
            'password' => $this->option('password') ?: $this->secret('Password (at least 8 characters)'),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8)],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $admin = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => 'admin',
            'status' => 'active',
        ]);

        ActivityLog::record(
            action: 'user_created',
            entityType: 'User',
            entityId: $admin->id,
            description: "Admin account '{$admin->name}' ({$admin->email}) created from the command line.",
            userId: $admin->id,
        );

        $this->info("Admin account created for {$admin->email}.");

        return self::SUCCESS;
    }
}
