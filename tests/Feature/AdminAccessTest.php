<?php

use App\Enums\AdminRole;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

it('redirects guests and serves the staff login without storefront data', function (string $path, string $locale) {
    $this->get("/$path/admin")->assertRedirect("/$path/admin/login");

    DB::enableQueryLog();
    $this->get("/$path/admin/login")
        ->assertOk()
        ->assertSee('lang="'.$locale.'"', false)
        ->assertCookie('language', $path)
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Login')
            ->where('locale', $locale)->missing('departments')->missing('staff'));

    expect(collect(DB::getQueryLog())->pluck('query')->implode(' '))->not->toContain('categories');
})->with([['en', 'en'], ['es', 'es'], ['pt-br', 'pt-BR']]);

it('keeps staff access separate from the web guard and public navigation', function () {
    $user = User::factory()->create(['active' => true, 'admin_role' => AdminRole::Admin]);
    $this->actingAs($user, 'web')->get('/en/admin')->assertRedirect('/en/admin/login');
    $this->assertGuest('admin');
    $this->actingAs($user, 'admin')->get('/es')->assertInertia(fn (Assert $page) => $page
        ->component('Home')->has('departments')->missing('staff'));
    $this->get('/fr/admin/login')->assertNotFound();
    $this->get('/en/admin/register')->assertNotFound();
    $this->get('/en/admin/logout')->assertMethodNotAllowed();
});

it('rotates the session on login, records the time and only shares the staff identity', function () {
    $user = User::factory()->create(['admin_role' => AdminRole::Admin, 'active' => true]);
    $this->freezeSecond();
    $this->get('/pt-br/admin/login');
    $id = session()->getId();
    $token = session()->token();

    $this->withCookie(config('session.cookie'), $id)->post('/pt-br/admin/login', [
        'email' => strtoupper($user->email), 'password' => 'password',
    ])->assertRedirect('/pt-br/admin')->assertSessionHasNoErrors();

    $this->assertAuthenticatedAs($user, 'admin')->assertGuest('web');
    expect(session()->getId())->not->toBe($id)
        ->and(session()->token())->not->toBe($token)
        ->and($user->refresh()->last_login_at->equalTo(now()))->toBeTrue();

    $this->withCookie(config('session.cookie'), session()->getId());
    Auth::forgetGuards();
    $this->get('/pt-br/admin')
        ->assertOk()
        ->assertDontSee($user->email)
        ->assertDontSee($user->password)
        ->assertDontSee($user->remember_token)
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Home')
            ->where('locale', 'pt-BR')->missing('departments')
            ->where('staff', ['name' => $user->name, 'role' => 'admin']));

    $this->get('/es/admin/login')->assertRedirect('/es/admin');
    $this->get('/es/admin')->assertInertia(fn (Assert $page) => $page->component('Admin/Home')->where('locale', 'es'));
});

it('gives the same response for all rejected credentials', function (?string $role, bool $active, string $password, bool $exists) {
    $email = 'staff@example.test';
    if ($exists) {
        User::factory()->create(['email' => $email, 'admin_role' => $role, 'active' => $active]);
    }

    $this->post('/pt-br/admin/login', compact('email', 'password'))
        ->assertRedirect('/pt-br/admin/login')
        ->assertSessionHasErrors(['credentials' => 'Não foi possível entrar com essas credenciais.'])
        ->assertSessionMissing('_old_input.password');
    $this->assertGuest('admin');
    expect(User::whereNotNull('last_login_at')->exists())->toBeFalse();
})->with([
    'wrong password' => ['admin', true, 'incorrect', true],
    'unknown email' => [null, false, 'password', false],
    'inactive' => ['admin', false, 'password', true],
    'no role' => [null, true, 'password', true],
]);

it('validates the fields in the requested language and redirects only to the local login', function () {
    $this->from('https://example.test/')->post('/es/admin/login', ['email' => 'invalid'])
        ->assertRedirect('/es/admin/login')
        ->assertSessionHasErrors(['email' => 'Escribe un correo electrónico válido.', 'password' => 'Escribe tu contraseña.']);
    $this->post('/en/admin/login', ['email' => [], 'password' => ['invalid']])
        ->assertSessionHasErrors(['email' => 'Enter your email address.', 'password' => 'Unable to sign in with these credentials.']);
});

it('rejects password input that bcrypt would truncate', function () {
    $password = str_repeat('x', 72);
    $user = User::factory()->create(['active' => true, 'admin_role' => AdminRole::Admin, 'password' => $password]);
    $this->post('/en/admin/login', ['email' => $user->email, 'password' => $password.'extra'])
        ->assertSessionHasErrors('password');
    $this->assertGuest('admin');
});

it('limits failed sign-ins across languages and email casing until the window expires', function () {
    $user = User::factory()->create(['active' => true, 'admin_role' => AdminRole::Editor]);
    $credentials = ['email' => $user->email, 'password' => 'password'];
    for ($i = 0; $i < 5; $i++) {
        $this->post('/en/admin/login', ['email' => strtoupper($user->email), 'password' => 'wrong'])
            ->assertSessionHasErrors(['credentials' => 'Unable to sign in with these credentials.']);
    }
    $this->post('/es/admin/login', $credentials)
        ->assertSessionHasErrors(['credentials' => 'Demasiados intentos. Vuelve a intentarlo en un minuto.']);
    $this->assertGuest('admin');

    $this->travel(61)->seconds();
    $this->post('/es/admin/login', $credentials)->assertRedirect('/es/admin');
    $this->assertAuthenticatedAs($user, 'admin');
});

it('invalidates the session and renews the CSRF token on logout', function () {
    $user = User::factory()->create(['active' => true, 'admin_role' => AdminRole::Editor]);
    $this->post('/es/admin/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/es/admin');
    $id = session()->getId();
    $token = session()->token();
    $this->withCookie(config('session.cookie'), $id)->post('/es/admin/logout')
        ->assertRedirect('/es/admin/login')->assertSessionMissing(Auth::guard('admin')->getName());
    $this->assertGuest('admin');
    expect(session()->getId())->not->toBe($id)->and(session()->token())->not->toBe($token);

    Auth::forgetGuards();
    $this->get('/es/admin')->assertRedirect('/es/admin/login');
});

it('ends an existing session when access is revoked in the database', function (array $change) {
    $user = User::factory()->create(['active' => true, 'admin_role' => AdminRole::Admin]);
    $this->post('/en/admin/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/en/admin');
    $this->withCookie(config('session.cookie'), session()->getId());
    User::whereKey($user)->update($change);

    Auth::forgetGuards();
    $this->get('/en/admin')->assertRedirect('/en/admin/login')
        ->assertSessionMissing(Auth::guard('admin')->getName());
    $this->assertGuest('admin');
})->with([[['active' => false]], [['admin_role' => null]]]);

it('allows staff home access but reserves sensitive permissions for active administrators', function (AdminRole $role) {
    $user = User::factory()->create(['active' => true, 'admin_role' => $role]);
    $this->actingAs($user, 'admin')->get('/en/admin')
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Home')->where('staff.role', $role->value));

    foreach (['manage-users', 'manage-permissions', 'view-audit-log'] as $ability) {
        expect($user->can($ability))->toBe($role === AdminRole::Admin);
    }

    $user->active = false;
    expect($user->canAny(['access-admin', 'manage-users', 'manage-permissions', 'view-audit-log']))->toBeFalse();
})->with(AdminRole::cases());

it('defaults to no privileges and rejects mass assignment of administrative fields', function () {
    $user = User::factory()->create()->refresh();
    $user->update(['active' => true, 'admin_role' => 'admin', 'last_login_at' => now()]);
    expect($user->refresh()->active)->toBeFalse()
        ->and($user->admin_role)->toBeNull()
        ->and($user->last_login_at)->toBeNull()
        ->and($user->can('access-admin'))->toBeFalse();

    expect(fn () => DB::table('users')->where('id', $user->id)->update(['admin_role' => 'unknown']))
        ->toThrow(QueryException::class, '23514');
});
