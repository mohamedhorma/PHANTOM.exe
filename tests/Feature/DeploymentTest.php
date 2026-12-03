<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Commands and safeguards used when putting the application online. */
class DeploymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_engine_admin_creates_an_administrator_with_a_generated_password(): void
    {
        $this->assertSame(0, Artisan::call('engine:admin', ['email' => 'Chief@Example.org']));

        $user = User::query()->where('email', 'chief@example.org')->firstOrFail();
        $this->assertSame(Role::Admin, $user->role);
        $this->assertSame('chief', $user->name);
        $this->assertNotNull($user->email_verified_at);

        preg_match('/Password: (\S+)/', Artisan::output(), $match);
        $this->assertTrue(Hash::check($match[1], $user->password));
    }

    public function test_engine_admin_changes_the_role_of_an_existing_account_without_touching_its_password(): void
    {
        $user = User::factory()->create(['email' => 'player@example.org']);
        $hash = $user->password;

        $this->artisan('engine:admin', ['email' => 'player@example.org', '--role' => 'editor'])
            ->expectsOutputToContain('Updated player@example.org with the editor role.')
            ->doesntExpectOutputToContain('Password:')
            ->assertSuccessful();

        $this->assertSame(Role::Editor, $user->fresh()->role);
        $this->assertSame($hash, $user->fresh()->password);
    }

    public function test_engine_admin_rejects_bad_input(): void
    {
        $this->artisan('engine:admin', ['email' => 'not-an-email'])->assertFailed();
        $this->artisan('engine:admin', ['email' => 'a@example.org', '--role' => 'owner'])->assertFailed();
        $this->artisan('engine:admin', ['email' => 'a@example.org', '--password' => 'short'])->assertFailed();
        $this->assertSame(0, User::query()->count());
    }

    public function test_engine_check_reports_blocking_problems(): void
    {
        config(['app.key' => '']);

        $this->artisan('engine:check')->expectsOutputToContain('APP_KEY is empty')->assertFailed();
    }

    public function test_engine_check_passes_on_a_ready_installation(): void
    {
        if (! is_file(public_path('build/manifest.json'))) {
            $this->markTestSkipped('Front-end not built.');
        }
        config(['engine.media.disk' => 'local']); // no public/storage link needed
        User::factory()->admin()->create();

        $this->artisan('engine:check')->expectsOutputToContain('Ready.')->assertSuccessful();
    }

    public function test_production_seeding_creates_no_demo_accounts(): void
    {
        $this->app['env'] = 'production';

        $this->app->make(DatabaseSeeder::class)->__invoke();

        $this->assertSame(0, User::query()->count());
    }

    public function test_pages_send_security_headers(): void
    {
        $this->get('/')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('Strict-Transport-Security');

        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_registration_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/register', ['name' => 'x', 'email' => 'bad', 'password' => 'x', 'password_confirmation' => 'y']);
        }

        $this->post('/register', [])->assertStatus(429);
    }
}
