<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_returns_a_token_and_the_user(): void
    {
        $user = User::factory()->create(['email' => 'awa@example.com']);

        $this->postJson('/api/login', [
            'email' => 'awa@example.com',
            'password' => 'password',
            'device_name' => 'phpunit',
        ])
            ->assertOk()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role' => ['value', 'label']]])
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.role.value', 'member');

        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_id' => $user->id, 'name' => 'phpunit']);
    }

    public function test_login_fails_with_a_wrong_password(): void
    {
        User::factory()->create(['email' => 'awa@example.com']);

        $this->postJson('/api/login', ['email' => 'awa@example.com', 'password' => 'wrong'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email')
            ->assertJsonMissingPath('token');
    }

    public function test_login_gives_the_same_error_for_an_unknown_email(): void
    {
        $this->postJson('/api/login', ['email' => 'nobody@example.com', 'password' => 'password'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Ces identifiants ne correspondent à aucun compte.');
    }

    public function test_login_requires_email_and_password(): void
    {
        $this->postJson('/api/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_login_is_throttled_after_five_attempts(): void
    {
        foreach (range(1, 5) as $ignored) {
            $this->postJson('/api/login', ['email' => 'x@example.com', 'password' => 'x'])->assertUnprocessable();
        }

        $this->postJson('/api/login', ['email' => 'x@example.com', 'password' => 'x'])
            ->assertTooManyRequests()
            ->assertJsonStructure(['message']);
    }

    public function test_me_returns_the_connected_user(): void
    {
        $user = $this->member();

        $this->actingAsUser($user)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonMissingPath('data.password');
    }

    public function test_protected_routes_return_401_without_token(): void
    {
        foreach (['/api/me', '/api/tasks', '/api/users', '/api/categories'] as $uri) {
            $this->getJson($uri)->assertUnauthorized()->assertExactJson(['message' => 'Non authentifié.']);
        }
    }

    public function test_401_is_json_even_without_accept_header(): void
    {
        $this->get('/api/tasks')
            ->assertUnauthorized()
            ->assertHeader('Content-Type', 'application/json');
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $user = $this->member();
        $token = $user->createToken('phpunit')->plainTextToken;

        $this->withToken($token)->postJson('/api/logout')->assertNoContent();
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_passwords_are_stored_hashed(): void
    {
        $user = User::factory()->create(['password' => 'secret-password']);

        $this->assertNotSame('secret-password', $user->getRawOriginal('password'));
        $this->assertTrue(Hash::check('secret-password', $user->getRawOriginal('password')));
    }
}
