<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered()
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_demo_account_is_prefilled_only_in_local_development()
    {
        config(['engine.demo_login' => ['email' => 'demo@example.org', 'password' => 'secret-demo']]);

        $this->app['env'] = 'local';
        $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('demo.email', 'demo@example.org'));

        $this->app['env'] = 'production';
        $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('demo', null));

        $this->app['env'] = 'local';
        config(['engine.demo_login.email' => null]);
        $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('demo', null));
    }

    public function test_users_can_authenticate_using_the_login_screen()
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password()
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
