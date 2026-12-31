<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
class PortalTest extends TestCase
{
    use DatabaseMigrations;

    public function test_student_and_admin_endpoints(): void
    {
        $student = User::factory()->create(['role_id' => 3]);
        $admin = User::factory()->create(['role_id' => 1]);
        $this->postJson('/api/login', ['email' => $student->email, 'password' => 'wrong-pass']);
        Sanctum::actingAs($student);
        foreach (['my-loans', 'reservations', 'fines'] as $p) $this->getJson("/api/student/$p")->assertOk();
        $this->deleteJson('/api/student/reservations/999')->assertStatus(422);
        $this->putJson('/api/student/password', ['current_password' => 'bad', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])->assertStatus(422);
        $this->putJson('/api/student/password', ['current_password' => 'password', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])->assertOk();
        $this->getJson('/api/admin/settings')->assertStatus(403);
        Sanctum::actingAs($admin);
        foreach (['settings', 'login-history', 'announcements', 'audit-logs'] as $p) $this->getJson("/api/admin/$p")->assertOk();
        $this->assertDatabaseHas('login_history', ['status' => 'failed']);
        $this->putJson('/api/admin/settings', ['settings' => ['fine_per_day' => 1000]])->assertOk();
        $this->assertDatabaseHas('settings', ['setting_key' => 'fine_per_day', 'setting_value' => '1000']);
        $this->postJson('/api/admin/announcements', ['title' => 'A', 'body' => 'B', 'audience' => 'all', 'status' => 'published'])->assertOk();
        $this->getJson('/api/notifications')->assertOk()->assertJsonCount(1, 'data');
        \Illuminate\Support\Facades\Storage::fake('local');
        $this->postJson('/api/admin/backups')->assertOk();
        $name = $this->getJson('/api/admin/backups')->assertOk()->json('data.0.name');
        $this->get("/api/admin/backups/$name")->assertOk();
        $extra = \Illuminate\Support\Facades\DB::table('categories')->insertGetId(['name_en' => 'Later', 'slug' => 'later']);
        $this->postJson("/api/admin/backups/$name/restore", ['password' => 'nope'])->assertStatus(422);
        $this->assertDatabaseHas('categories', ['id' => $extra]);
        $this->travel(2)->seconds();
        $this->postJson("/api/admin/backups/$name/restore", ['password' => 'password'])->assertOk();
        $this->assertDatabaseMissing('categories', ['id' => $extra]);
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
        $this->assertCount(2, $this->getJson('/api/admin/backups')->json('data'));
        $this->postJson('/api/staff/books', ['title' => 'T', 'author' => 'A', 'isbn' => '9780132350884', 'total_copies' => 1,
            'category_id' => \Illuminate\Support\Facades\DB::table('categories')->insertGetId(['name_en' => 'C', 'slug' => 'c'])])->assertCreated();
        $this->assertDatabaseHas('activity_logs', ['user_id' => $admin->id]);
        $book = \Illuminate\Support\Facades\DB::table('books')->value('id');
        $res = \Illuminate\Support\Facades\DB::table('reservations')->insertGetId(['user_id' => $student->id, 'book_id' => $book, 'status' => 'waiting']);
        $this->getJson('/api/staff/reservations')->assertOk()->assertJsonCount(1, 'data');
        $this->postJson("/api/staff/reservations/$res/approve")->assertSuccessful();
        $this->assertDatabaseHas('reservations', ['id' => $res, 'status' => 'fulfilled']);
        $this->assertDatabaseHas('loans', ['user_id' => $student->id]);
        $this->getJson('/api/staff/borrow-requests')->assertOk();
        $this->getJson('/api/staff/fines?status=paid')->assertOk();
        $this->getJson('/api/staff/circulation/loans?overdue=1')->assertOk();
    }
}
