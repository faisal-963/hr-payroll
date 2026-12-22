<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\PersonalAccessToken;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/** POST /api/login issues a Sanctum bearer token; everything else needs one. */
class AuthenticationTest extends HrTestCase
{
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->worker->user;
    }

    #[Test]
    public function every_route_except_login_and_careers_needs_a_token(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RoutingRoute $route) => str_starts_with($route->uri(), 'api/') && ! in_array($route->uri(), ['api/login', 'api/careers', 'api/careers/{vacancy}'], true));
        $this->assertGreaterThan(60, $routes->count());

        foreach ($routes as $route) {
            $uri = '/'.preg_replace('/\{\w+\}/', '1', str_replace('{month}', '2026-01', $route->uri()));
            $this->assertSame(401, $this->json($route->methods()[0], $uri)->status(), $uri);
        }
    }

    #[Test]
    public function a_client_that_does_not_ask_for_json_also_gets_401(): void
    {
        // Laravel's default guest redirect to route('login') would be a 500 here.
        $this->get('/api/employees')->assertUnauthorized()->assertJsonPath('message', 'Unauthenticated.');
    }

    #[Test]
    public function login_returns_a_token_that_opens_the_api(): void
    {
        $this->freezeSecond();
        config(['sanctum.expiration' => 480]);

        $response = $this->login($this->user)->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('expires_at', now()->addHours(8)->toIso8601String());

        $this->withToken($response->json('token'))->getJson('/api/me')->assertOk()->assertJsonPath('data.id', $this->user->id);
    }

    public static function wrongCredentials(): array
    {
        return [
            'wrong password' => ['worker@example.com', 'wrong'],
            'unknown email' => ['nobody@example.com', 'password'],
        ];
    }

    #[Test]
    #[DataProvider('wrongCredentials')]
    public function wrong_credentials_are_refused_without_saying_which_part_is_wrong(string $email, string $password): void
    {
        $this->user->update(['email' => 'worker@example.com']);

        $this->postJson('/api/login', ['email' => $email, 'password' => $password])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'The provided credentials are incorrect.');
        $this->assertSame(0, PersonalAccessToken::count());
    }

    #[Test]
    public function login_validates_its_input(): void
    {
        $this->postJson('/api/login')->assertJsonValidationErrors(['email', 'password']);
        $this->postJson('/api/login', ['email' => ['x'], 'password' => ['x']])->assertJsonValidationErrors(['email', 'password']);
    }

    #[Test]
    public function login_is_limited_to_ten_attempts_per_minute(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/login')->assertUnprocessable();
        }

        $this->postJson('/api/login')->assertTooManyRequests();
    }

    #[Test]
    public function a_deactivated_user_cannot_log_in(): void
    {
        $this->user->update(['is_active' => false]);

        $this->login($this->user)->assertUnprocessable()->assertJsonPath('errors.email.0', 'This account has been deactivated.');
        $this->assertSame(0, PersonalAccessToken::count());
    }

    #[Test]
    public function a_token_that_is_left_over_after_deactivation_is_refused_and_revoked(): void
    {
        $token = $this->user->createToken('api')->plainTextToken;
        $this->user->update(['is_active' => false]);

        $this->withToken($token)->getJson('/api/employees')->assertForbidden();
        $this->assertSame(0, PersonalAccessToken::count());
    }

    #[Test]
    public function tokens_expire(): void
    {
        config(['sanctum.expiration' => 60]);
        $token = $this->login($this->user)->json('token');

        $this->travel(59)->minutes();
        $this->withToken($token)->getJson('/api/me')->assertOk();

        $this->travel(2)->minutes();
        $this->app['auth']->forgetGuards(); // a new request in real life: no cached user
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    #[Test]
    public function logout_only_revokes_the_token_in_use(): void
    {
        $phone = $this->user->createToken('phone')->plainTextToken;
        $laptop = $this->user->createToken('laptop')->plainTextToken;

        $this->withToken($phone)->postJson('/api/logout')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($phone)->getJson('/api/me')->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->withToken($laptop)->getJson('/api/me')->assertOk();
    }

    #[Test]
    public function me_describes_the_user(): void
    {
        $this->as($this->worker)->getJson('/api/me')->assertOk()->assertExactJson(['data' => [
            'id' => $this->user->id, 'name' => $this->user->name, 'email' => $this->user->email, 'role' => 'employee',
            'employee_id' => $this->worker->id, 'leads_team' => true, 'currency' => 'USD',
        ]]);
        $this->as($this->hr)->getJson('/api/me')->assertJsonPath('data.role', 'hr')->assertJsonPath('data.employee_id', null)->assertJsonPath('data.leads_team', false);
    }

    private function login(User $user)
    {
        return $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password']);
    }
}
