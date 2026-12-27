<?php

use App\Enums\AdminRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

it('creates an active administrator with a hashed password through interactive prompts', function () {
    $password = Str::password(24);
    $this->artisan('arsenal:create-admin')
        ->expectsQuestion('Name', 'Test Administrator')
        ->expectsQuestion('Email address', 'Staff@Example.test')
        ->expectsQuestion('Password', $password)
        ->expectsQuestion('Confirm password', $password)
        ->doesntExpectOutputToContain($password)
        ->assertSuccessful();

    $user = User::whereEmail('staff@example.test')->sole();
    expect($user->name)->toBe('Test Administrator')
        ->and($user->active)->toBeTrue()
        ->and($user->admin_role)->toBe(AdminRole::Admin)
        ->and($user->last_login_at)->toBeNull()
        ->and(Hash::check($password, $user->password))->toBeTrue();
});

it('refuses duplicate email addresses without promoting or modifying existing users', function () {
    $user = User::factory()->create(['email' => 'Staff@Example.test'])->refresh();
    $this->artisan('arsenal:create-admin')
        ->expectsQuestion('Name', 'Test Administrator')
        ->expectsQuestion('Email address', 'staff@example.test')
        ->expectsOutputToContain('already in use')
        ->assertFailed();

    expect(User::sole()->getAttributes())->toBe($user->getAttributes());
});

it('refuses invalid names and email addresses before prompting for a password', function (string $name, string $email) {
    $this->artisan('arsenal:create-admin')
        ->expectsQuestion('Name', $name)
        ->expectsQuestion('Email address', $email)
        ->assertFailed();
    $this->assertDatabaseCount('users', 0);
})->with([['   ', 'staff@example.test'], ['Test Administrator', 'invalid']]);

it('refuses weak, oversized or mismatched passwords', function (string $password, string $confirmation) {
    $this->artisan('arsenal:create-admin')
        ->expectsQuestion('Name', 'Test Administrator')
        ->expectsQuestion('Email address', 'staff@example.test')
        ->expectsQuestion('Password', $password)
        ->expectsQuestion('Confirm password', $confirmation)
        ->assertFailed();
    $this->assertDatabaseCount('users', 0);
})->with([
    'too short' => ['short', 'short'],
    'over bcrypt byte limit' => [str_repeat('á', 37), str_repeat('á', 37)],
    'different confirmation' => [Str::password(20), Str::password(20)],
]);
