<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BorrowRequestTest extends TestCase
{
    use DatabaseMigrations;

    public function test_request_approve_and_return(): void
    {
        $student = User::factory()->create(['role_id' => 3]);
        $librarian = User::factory()->create(['role_id' => 2]);
        $book = DB::table('books')->insertGetId(['title' => 'T', 'total_copies' => 1, 'available_copies' => 1]);

        Sanctum::actingAs($student);
        $id = $this->postJson('/api/student/borrow-requests', ['book_id' => $book])->assertCreated()->json('id');
        $this->postJson('/api/student/borrow-requests', ['book_id' => $book])->assertStatus(422);

        Sanctum::actingAs($librarian);
        $this->postJson("/api/staff/borrow-requests/$id/approve")->assertCreated();
        $this->postJson("/api/staff/borrow-requests/$id/approve")->assertStatus(422);
        $loan = DB::table('loans')->where('user_id', $student->id)->value('id');
        Sanctum::actingAs($student);
        $this->postJson("/api/student/loans/$loan/return-request")->assertOk();
        $this->postJson("/api/student/loans/$loan/return-request")->assertStatus(422);
        $this->getJson('/api/student/return-requests')->assertJsonCount(1, 'data');
        Sanctum::actingAs($librarian);
        $this->getJson('/api/staff/return-requests')->assertJsonCount(1, 'data');
        $this->postJson('/api/staff/circulation/return', ['loan_id' => $loan])->assertOk();
        $this->getJson('/api/staff/return-requests')->assertJsonCount(0, 'data');
        $this->assertDatabaseHas('books', ['id' => $book, 'available_copies' => 1]);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $librarian->id, 'action' => 'POST staff/borrow-requests/{id}/approve']);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $student->id, 'action' => 'POST student/borrow-requests']);

        // Suspended by staff, then released.
        $this->postJson("/api/staff/students/{$student->id}/block", ['reason' => 'x'])->assertOk();
        Sanctum::actingAs($student);
        $this->postJson('/api/student/borrow-requests', ['book_id' => $book])->assertStatus(422);
        Sanctum::actingAs($librarian);
        $this->postJson("/api/staff/students/{$student->id}/unblock")->assertOk();

        // 20,000 in fines blocks new loans and unblocking; paying releases it.
        $fine = DB::table('fines')->insertGetId(['user_id' => $student->id, 'loan_id' => $loan, 'amount' => 20000, 'reason' => 't', 'status' => 'unpaid']);
        DB::table('settings')->where('setting_key', 'max_unpaid_fine')->update(['setting_value' => 20000]);
        $this->postJson("/api/staff/students/{$student->id}/unblock")->assertStatus(422);
        Sanctum::actingAs($student);
        $this->postJson('/api/student/borrow-requests', ['book_id' => $book])->assertStatus(422);
        Sanctum::actingAs($librarian);
        $this->postJson("/api/staff/fines/$fine/pay")->assertOk();
        Sanctum::actingAs($student);
        $second = $this->postJson('/api/student/borrow-requests', ['book_id' => $book])->assertCreated()->json('id');
        Sanctum::actingAs($librarian);
        $this->postJson("/api/staff/borrow-requests/$second/reject")->assertStatus(422);
        $this->postJson("/api/staff/borrow-requests/$second/reject", ['reason' => 'damaged'])->assertOk();
    }
}
