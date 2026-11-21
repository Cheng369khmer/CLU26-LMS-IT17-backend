<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_protected_routes(): void
    {
        $this->getJson('/api/admin/users')->assertStatus(401);
        $this->getJson('/api/staff/books')->assertStatus(401);
        $this->getJson('/api/student/my-loans')->assertStatus(401);
    }

    public function test_suspended_user_is_blocked_with_403(): void
    {
        $suspended = User::factory()->create(['role' => 'student', 'status' => 'suspended']);
        Sanctum::actingAs($suspended);

        $this->getJson('/api/student/my-loans')->assertStatus(403);
    }

    public function test_student_role_permissions(): void
    {
        $student = User::factory()->create(['role' => 'student', 'status' => 'active']);
        Sanctum::actingAs($student);

        $this->getJson('/api/student/my-loans')->assertStatus(200);
        $this->getJson('/api/staff/books')->assertStatus(403);
        $this->getJson('/api/admin/users')->assertStatus(403);
    }

    public function test_librarian_role_permissions(): void
    {
        $librarian = User::factory()->create(['role' => 'librarian', 'status' => 'active']);
        Sanctum::actingAs($librarian);

        $this->getJson('/api/staff/books')->assertStatus(200);
        $this->getJson('/api/admin/users')->assertStatus(403);
        $this->getJson('/api/student/my-loans')->assertStatus(403);
    }

    public function test_admin_role_permissions(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/users')->assertStatus(200);
        $this->getJson('/api/staff/books')->assertStatus(200);
        $this->getJson('/api/student/my-loans')->assertStatus(403);
    }
}