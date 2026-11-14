<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Sign in to '.config('cargotrace.brand'));
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create([
            'email' => 'operator@cargotrace.test',
            'password' => bcrypt('password123'),
            'role' => UserRole::OPERATOR,
        ]);

        $response = $this->post('/login', [
            'email' => 'operator@cargotrace.test',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard'));
    }

    public function test_users_cannot_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@cargotrace.test',
            'password' => bcrypt('correct-password'),
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@cargotrace.test',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect(route('login'));
    }

    public function test_guests_cannot_access_dashboard(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect(route('login'));
    }

    public function test_customer_can_register_via_web(): void
    {
        $response = $this->post('/register', [
            'name' => 'Wawa',
            'email' => 'adinda@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'company_name' => 'Nusantara Logistics Ltd',
            'phone' => '+62-811-2233-445',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('users', [
            'email' => 'adinda@example.com',
            'role' => UserRole::CUSTOMER->value,
            'company_name' => 'Nusantara Logistics Ltd',
        ]);
    }

    public function test_api_login_returns_sanctum_bearer_token(): void
    {
        $user = User::factory()->create([
            'email' => 'api_customer@cargotrace.test',
            'password' => bcrypt('secret123'),
            'role' => UserRole::CUSTOMER,
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'api_customer@cargotrace.test',
            'password' => 'secret123',
            'device_name' => 'TestRunner',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'user' => ['id', 'name', 'email', 'role'],
                    'token',
                    'token_type',
                ],
            ]);
    }

    public function test_api_login_with_invalid_credentials_returns_401(): void
    {
        $user = User::factory()->create([
            'email' => 'api_user@cargotrace.test',
            'password' => bcrypt('valid123'),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'api_user@cargotrace.test',
            'password' => 'invalid_password',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'The provided credentials do not match our records.',
            ]);
    }

    public function test_api_user_endpoint_requires_authentication(): void
    {
        $response = $this->getJson('/api/user');

        $response->assertStatus(401);
    }

    public function test_api_user_endpoint_returns_authenticated_user_profile(): void
    {
        $user = User::factory()->create([
            'name' => 'Jane Operator',
            'email' => 'jane@cargotrace.test',
            'role' => UserRole::OPERATOR,
        ]);

        $token = $user->createToken('test_suite')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/user');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $user->id,
                    'name' => 'Jane Operator',
                    'email' => 'jane@cargotrace.test',
                    'role' => UserRole::OPERATOR->value,
                ],
            ]);
    }
}

