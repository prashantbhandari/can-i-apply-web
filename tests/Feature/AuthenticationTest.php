<?php

namespace Tests\Feature;

use App\Models\Analysis;
use App\Models\LlmSetting;
use App\Models\Profile;
use App\Models\Resume;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function protectedRoutes(): array
    {
        return [
            'dashboard' => ['/dashboard'],
            'history' => ['/analyses'],
            'analyse' => ['/analyses/create'],
            'profile' => ['/profile'],
            'settings' => ['/settings'],
        ];
    }

    #[DataProvider('protectedRoutes')]
    public function test_guests_are_sent_to_the_login_page(string $uri): void
    {
        $this->get($uri)->assertRedirect(route('login'));
    }

    public function test_the_login_and_register_pages_render(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Log in');
        $this->get(route('register'))->assertOk()->assertSee('Create account');
    }

    public function test_a_visitor_can_register(): void
    {
        $this->post(route('register'), [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs(User::sole());
    }

    public function test_the_first_user_claims_data_saved_before_accounts_existed(): void
    {
        $records = [
            Profile::factory()->create(['user_id' => null]),
            LlmSetting::factory()->create(['user_id' => null]),
            Resume::factory()->create(['user_id' => null]),
            Analysis::factory()->create(['user_id' => null]),
        ];

        $this->post(route('register'), [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ]);

        foreach ($records as $record) {
            $this->assertDatabaseHas($record->getTable(), ['id' => $record->id, 'user_id' => User::sole()->id]);
        }
    }

    public function test_later_users_do_not_claim_unowned_data(): void
    {
        User::factory()->create();
        $analysis = Analysis::factory()->create(['user_id' => null]);

        $this->post(route('register'), [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ]);

        $this->assertDatabaseHas('analyses', ['id' => $analysis->id, 'user_id' => null]);
    }

    public function test_a_user_can_log_in_and_out(): void
    {
        $user = User::factory()->create();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_a_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_repeated_login_attempts_are_throttled(): void
    {
        foreach (range(1, 6) as $attempt) {
            $this->post(route('login'), ['email' => 'jane@example.com', 'password' => 'wrong']);
        }

        $this->post(route('login'), ['email' => 'jane@example.com', 'password' => 'wrong'])
            ->assertTooManyRequests();
    }
}
