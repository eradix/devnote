<?php

use App\Models\User;

test('a visitor can register and lands on the notes list', function () {
    $response = $this->post('/register', [
        'name' => 'Gerald',
        'email' => 'gerald@example.test',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertRedirect(route('notes.index'));
    $this->assertAuthenticated();
    expect(User::where('email', 'gerald@example.test')->exists())->toBeTrue();
});

test('registration rejects a mismatched password confirmation', function () {
    $this->post('/register', [
        'name' => 'Gerald',
        'email' => 'gerald@example.test',
        'password' => 'password123',
        'password_confirmation' => 'different123',
    ])->assertSessionHasErrors('password');

    $this->assertGuest();
});

test('a registered user can log in', function () {
    $user = User::factory()->create(['password' => 'password123']);

    $this->post('/login', ['email' => $user->email, 'password' => 'password123'])
        ->assertRedirect(route('notes.index'));

    $this->assertAuthenticatedAs($user);
});

test('bad credentials are rejected', function () {
    $user = User::factory()->create(['password' => 'password123']);

    $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('guests are redirected away from the notes list', function () {
    $this->get('/')->assertRedirect(route('login'));
});

test('repeated failed logins are eventually rate limited', function () {
    $user = User::factory()->create(['password' => 'password123']);

    // Five failures are allowed, the sixth is locked out.
    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => 'Those credentials do not match our records.']);
    }

    $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])
        ->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toContain('Too many login attempts');
});

test('a lockout blocks even the correct password', function () {
    $user = User::factory()->create(['password' => 'password123']);

    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
    }

    $this->post('/login', ['email' => $user->email, 'password' => 'password123']);

    $this->assertGuest();
});

test('a successful login clears the attempt counter', function () {
    $user = User::factory()->create(['password' => 'password123']);

    $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
    $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);

    $this->post('/login', ['email' => $user->email, 'password' => 'password123']);
    $this->assertAuthenticated();

    // The counter was cleared, so a fresh run of failures is allowed again.
    $this->post('/logout');
    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => 'Those credentials do not match our records.']);
    }
});

test('the rate limiter is keyed per email, not globally', function () {
    $victim = User::factory()->create(['password' => 'password123']);
    $attacked = User::factory()->create(['password' => 'password123']);

    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', ['email' => $attacked->email, 'password' => 'wrong']);
    }

    // A different account from the same IP is unaffected.
    $this->post('/login', ['email' => $victim->email, 'password' => 'password123']);

    $this->assertAuthenticatedAs($victim);
});
