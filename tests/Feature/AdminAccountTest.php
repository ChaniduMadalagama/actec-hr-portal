<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admins_can_list_or_create_admin_accounts(): void
    {
        $endpoint = '/api/v1/admin/users/admins';
        $this->getJson($endpoint)->assertUnauthorized();
        $this->postJson($endpoint)->assertUnauthorized();

        $tech = User::factory()->create(['username' => 'field-tech', 'role' => 'technician']);
        $this->actingAs($tech)->getJson($endpoint)->assertForbidden();
        $this->postJson($endpoint)->assertForbidden();
    }

    public function test_new_admin_can_sign_in_with_the_generated_password(): void
    {
        $endpoint = '/api/v1/admin/users/admins';
        $admin = User::factory()->create(['username' => 'dispatch-owner', 'role' => 'admin']);
        User::factory()->create(['username' => 'field-tech', 'role' => 'technician']);
        $data = [
            'name' => 'Operations Admin',
            'email' => 'operations@example.test',
            'username' => 'operations',
        ];

        $response = $this->actingAs($admin)->postJson($endpoint, $data)
            ->assertCreated()->assertJsonPath('admin.username', 'operations');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $password = $response->json('initialPassword');
        $created = User::where('username', 'operations')->firstOrFail();
        $this->assertSame('admin', $created->role);
        $this->assertNotSame($password, $created->password);
        $this->assertTrue(Hash::check($password, $created->password));

        $this->postJson($endpoint, $data)->assertUnprocessable()->assertJsonValidationErrors(['username', 'email']);
        $this->getJson($endpoint)->assertOk()->assertJsonCount(2)
            ->assertJsonMissingPath('0.initialPassword')->assertJsonMissingPath('0.password')
            ->assertJsonMissingPath('1.initialPassword')->assertJsonMissingPath('1.password');

        $this->postJson('/api/v1/auth/login', ['username' => 'operations', 'password' => $password])
            ->assertOk()->assertJsonPath('user.role', 'admin')->assertJsonStructure(['token']);
    }
}
