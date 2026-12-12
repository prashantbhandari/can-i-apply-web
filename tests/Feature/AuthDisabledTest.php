<?php

namespace Tests\Feature;

use App\Models\Analysis;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AuthDisabledTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['auth.enabled' => false]);
    }

    public function test_pages_open_without_logging_in(): void
    {
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Log out');

        $this->get(route('settings.edit'))
            ->assertOk()
            ->assertDontSee('Change password')
            ->assertSee('Generate token');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_the_first_account_and_its_data_are_used(): void
    {
        $first = User::factory()->create();
        User::factory()->create();
        $analysis = Analysis::factory()->for($first)->create();

        $this->withSession(['password_hash_web' => 'left-over-from-another-account'])
            ->get(route('analyses.show', $analysis))
            ->assertOk();

        $this->assertAuthenticatedAs($first);
    }

    public function test_data_saved_without_an_owner_stays_visible(): void
    {
        $analysis = Analysis::factory()->create(['user_id' => null]);

        $this->get(route('analyses.show', $analysis))->assertOk();
    }

    public function test_the_login_page_redirects_to_the_dashboard(): void
    {
        $this->get(route('login'))->assertRedirect(route('dashboard'));
    }

    public function test_the_extension_api_still_requires_a_token(): void
    {
        $this->getJson('/api/sync/profile')->assertUnauthorized();
    }

    public function test_registering_after_auth_is_turned_on_takes_over_the_local_account(): void
    {
        $this->get(route('dashboard'));
        $local = User::sole();

        config(['auth.enabled' => true]);
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        $this->post(route('register'), [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseCount('users', 1);
        $this->assertSame('jane@example.com', $local->fresh()->email);
    }
}
