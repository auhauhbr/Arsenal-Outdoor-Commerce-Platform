<?php

namespace App\Console\Commands;

use App\AdminSession;
use App\Enums\AdminRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    protected $signature = 'arsenal:create-admin';

    protected $description = 'Create an active Arsenal administrator';

    public function handle(): int
    {
        $name = trim((string) $this->ask('Name'));
        $email = mb_strtolower(trim((string) $this->ask('Email address')));
        $identity = Validator::make(compact('name', 'email'), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        if ($identity->fails()) {
            $this->error($identity->errors()->first());

            return self::FAILURE;
        }

        if (User::whereRaw('lower(email) = ?', [$email])->exists()) {
            $this->error('This email address is already in use.');

            return self::FAILURE;
        }

        $this->line('Use at least 15 characters and at most 72 bytes.');
        $password = $this->secret('Password', false);
        $confirmation = $this->secret('Confirm password', false);
        $validator = Validator::make([
            'password' => $password,
            'password_confirmation' => $confirmation,
        ], [
            'password' => ['bail', 'required', 'confirmed', Password::min(15), AdminSession::PASSWORD_FORMAT],
        ], [
            'password.regex' => 'Passwords must fit within 72 bytes and contain no null bytes.',
        ]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $user = new User(compact('name', 'email'));
        $user->password = Hash::make($password);
        $user->admin_role = AdminRole::Admin;
        $user->active = true;

        try {
            $user->save();
        } catch (UniqueConstraintViolationException) {
            $this->error('This email address is already in use.');

            return self::FAILURE;
        }

        $this->info('Administrator created.');

        return self::SUCCESS;
    }
}
