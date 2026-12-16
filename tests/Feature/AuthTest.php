<?php

namespace Tests\Feature;

use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = $this->userWithRole('admin');

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        $user = $this->userWithRole('admin');

        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'salah-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_user_can_logout(): void
    {
        $user = $this->userWithRole('coach');

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_forgot_password_sends_reset_link_notification(): void
    {
        Notification::fake();

        $user = $this->userWithRole('coach');

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_forgot_password_rejects_unknown_email(): void
    {
        $this->post(route('password.email'), ['email' => 'tidak-ada@example.test'])
            ->assertSessionHasErrors('email');
    }

    public function test_reset_password_page_renders(): void
    {
        $this->get(route('password.reset', ['token' => 'abc', 'email' => 'user@example.test']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/ResetPassword')
                ->where('token', 'abc')
                ->where('email', 'user@example.test'));
    }

    public function test_user_can_reset_password_with_valid_token(): void
    {
        $user = $this->userWithRole('parent');
        $token = Password::broker()->createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ])->assertRedirect(route('login'));

        $user->refresh();

        $this->assertTrue(Hash::check('PasswordBaru123', $user->password));
        $this->assertFalse(Hash::check('password', $user->password));
    }

    public function test_reset_password_rejects_invalid_token(): void
    {
        $user = $this->userWithRole('parent');

        $this->post(route('password.update'), [
            'token' => 'token-salah',
            'email' => $user->email,
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_profile_password_can_be_updated(): void
    {
        $user = $this->userWithRole('athlete');

        $this->actingAs($user)
            ->put(route('profile.password'), [
                'current_password' => 'password',
                'password' => 'PasswordBaru123',
                'password_confirmation' => 'PasswordBaru123',
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('PasswordBaru123', $user->fresh()->password));
    }
}
