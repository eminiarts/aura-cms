<?php

namespace Tests\Feature\Auth;

use Aura\Base\Events\LoggedIn;
use Aura\Base\Resources\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Event;
use Laravel\Fortify\LoginRateLimiter;

beforeEach(function () {
    config(['aura.auth.registration' => true]);
});

describe('Login Screen', function () {
    test('login page renders successfully', function () {
        $this->get(route('login'))
            ->assertSuccessful()
            ->assertSee('Log in')
            ->assertSee('Email')
            ->assertSee('Password');
    });

    test('login page renders in local env when no users exist', function () {
        app()['env'] = 'local';

        $this->get(route('login'))
            ->assertSuccessful()
            ->assertSee('Log in');
    });

    test('login page shows remember me checkbox', function () {
        $this->get(route('login'))
            ->assertSee('Remember me');
    });

    test('login page shows forgot password link', function () {
        $this->get(route('login'))
            ->assertSee('Forgot your password?');
    });

    test('login page shows registration link when enabled', function () {
        config(['aura.auth.registration' => true]);

        $this->get(route('login'))
            ->assertSee('Register');
    });

    test('login page hides registration link when disabled', function () {
        config(['aura.auth.registration' => false]);

        $this->get(route('login'))
            ->assertDontSee('Register.');
    });
});

describe('Authentication', function () {
    test('a mixed-case registration can sign back in with another casing', function () {
        $this->post(route('aura.register'), [
            'name' => 'Alex',
            'team' => 'Studio',
            'email' => 'Alex@Example.com',
            'password' => 'strong-password',
            'password_confirmation' => 'strong-password',
        ])->assertSessionHasNoErrors();

        $user = auth()->user();
        expect($user->email)->toBe('Alex@Example.com');
        $this->post(route('aura.logout'));

        $this->post(route('login'), [
            'email' => 'alex@example.COM',
            'password' => 'strong-password',
        ])->assertRedirect(config('aura.auth.redirect'));

        expect(auth()->id())->toBe($user->id);
    });

    test('legacy accounts that differ only in email case require an exact match', function () {
        User::factory()->create(['email' => 'alex@example.com']);
        $user = User::factory()->create(['email' => 'Alex@example.com']);

        $this->post(route('login'), [
            'email' => 'ALEX@example.com',
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(config('aura.auth.redirect'));
        expect(auth()->id())->toBe($user->id);
    });

    test('user can authenticate with valid credentials', function () {
        $user = User::factory()->create();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])
            ->assertRedirect(config('aura.auth.redirect'));

        $this->assertAuthenticated();
        expect(auth()->id())->toBe($user->id);
    });

    test('user cannot authenticate with invalid password', function () {
        $user = User::factory()->create();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    });

    test('user cannot authenticate with non-existent email', function () {
        $this->post(route('login'), [
            'email' => 'nonexistent@example.com',
            'password' => 'password',
        ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    });

    test('logged in event is dispatched on successful authentication', function () {
        Event::fake([LoggedIn::class]);

        $user = User::factory()->create();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        Event::assertDispatched(LoggedIn::class, function ($event) use ($user) {
            return $event->user->id === $user->id;
        });
    });

    test('session is regenerated after login', function () {
        $user = User::factory()->create();
        $oldSessionId = session()->getId();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        expect(session()->getId())->not->toBe($oldSessionId);
    });
});

describe('Validation', function () {
    test('email is required', function () {
        $this->post(route('login'), [
            'password' => 'password',
        ])
            ->assertSessionHasErrors('email');
    });

    test('password is required', function () {
        $this->post(route('login'), [
            'email' => 'test@example.com',
        ])
            ->assertSessionHasErrors('password');
    });

    test('email must be valid format', function () {
        $this->post(route('login'), [
            'email' => 'invalid-email',
            'password' => 'password',
        ])
            ->assertSessionHasErrors('email');
    });
});

describe('Rate Limiting', function () {
    test('user is rate limited after too many failed attempts', function () {
        Event::fake([Lockout::class]);
        $user = User::factory()->create();

        // Make 5 failed login attempts
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), [
                'email' => $user->email,
                'password' => 'wrong-password',
            ]);
        }

        // The 6th attempt should be rate limited
        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])
            ->assertSessionHasErrors('email');

        Event::assertDispatched(Lockout::class);
    });

    test('rate limit is cleared after successful login', function () {
        $user = User::factory()->create();

        // Make some failed attempts (but not enough to trigger lockout)
        for ($i = 0; $i < 3; $i++) {
            $this->post(route('login'), [
                'email' => $user->email,
                'password' => 'wrong-password',
            ]);
        }

        // Successful login should clear rate limit
        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        expect(app(LoginRateLimiter::class)->attempts(request()))->toBe(0);
    });
});

describe('Remember Me', function () {
    test('user can login with remember me option', function () {
        $user = User::factory()->create();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
            'remember' => true,
        ])
            ->assertRedirect(config('aura.auth.redirect'));

        $this->assertAuthenticated();
    });
});

describe('Logout', function () {
    test('authenticated user can logout', function () {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('aura.logout'))
            ->assertRedirect('/');

        $this->assertGuest();
    });

    test('session is invalidated on logout', function () {
        $user = User::factory()->create();
        $this->actingAs($user);
        $oldSessionId = session()->getId();

        $this->post(route('aura.logout'));

        expect(session()->getId())->not->toBe($oldSessionId);
    });
});
