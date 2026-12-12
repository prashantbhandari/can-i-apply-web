<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PasswordControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const VALID = [
        'current_password' => 'password',
        'password' => 'new-secret-password',
        'password_confirmation' => 'new-secret-password',
    ];

    public function test_the_password_can_be_changed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('password.update'), self::VALID)
            ->assertRedirect(route('settings.edit'))
            ->assertSessionHas('status', 'Password changed.');

        $this->assertTrue(Hash::check('new-secret-password', $user->fresh()->password));
        $this->get(route('settings.edit'))->assertOk();
    }

    public function test_a_session_opened_with_the_old_password_is_signed_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['password_hash_web' => 'hash-of-the-old-password'])
            ->get(route('settings.edit'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function invalidInput(): array
    {
        return [
            'wrong current password' => [['current_password' => 'nope'], 'current_password'],
            'too short' => [['password' => 'short', 'password_confirmation' => 'short'], 'password'],
            'confirmation mismatch' => [['password_confirmation' => 'something-else'], 'password'],
        ];
    }

    /**
     * @param  array<string, string>  $overrides
     */
    #[DataProvider('invalidInput')]
    public function test_update_rejects(array $overrides, string $errorKey): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('password.update'), [...self::VALID, ...$overrides])
            ->assertSessionHasErrors($errorKey);

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_guests_cannot_change_a_password(): void
    {
        $this->put(route('password.update'), self::VALID)->assertRedirect(route('login'));
    }
}
