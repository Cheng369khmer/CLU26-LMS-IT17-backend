<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudentRulesTest extends TestCase
{
    use DatabaseMigrations;

    private User $student;
    private User $librarian;

    protected function setUp(): void
    {
        parent::setUp();
        $this->student = User::factory()->create(['role_id' => 3]);
        $this->librarian = User::factory()->create(['role_id' => 2]);
        foreach (['fine_per_day' => 1000, 'max_unpaid_fine' => 20000] as $key => $value) {
            DB::table('settings')->updateOrInsert(['setting_key' => $key], ['setting_value' => $value]);
        }
    }

    private function book(int $available = 1): int
    {
        return DB::table('books')->insertGetId(['title' => 'T', 'total_copies' => 1, 'available_copies' => $available]);
    }

    private function requestBook(int $book)
    {
        Sanctum::actingAs($this->student);

        return $this->postJson('/api/student/borrow-requests', ['book_id' => $book]);
    }

    /** Borrow a book, move its due date into the past, then return it. */
    private function returnLate(int $days): void
    {
        $id = $this->requestBook($this->book())->assertCreated()->json('id');
        Sanctum::actingAs($this->librarian);
        $this->postJson("/api/staff/borrow-requests/$id/approve")->assertCreated();
        $loan = DB::table('loans')->where('user_id', $this->student->id)->value('id');
        DB::table('loans')->where('id', $loan)
            ->update(['due_date' => now('Asia/Phnom_Penh')->subDays($days)->toDateString()]);
        $this->postJson('/api/staff/circulation/return', ['loan_id' => $loan])->assertOk();
    }

    public function test_out_of_stock_book_can_be_reserved(): void
    {
        $book = $this->book(0);
        Sanctum::actingAs($this->student);
        $this->postJson('/api/student/reservations', ['book_id' => $book])->assertSuccessful();
        $this->assertDatabaseHas('reservations', ['user_id' => $this->student->id, 'book_id' => $book, 'status' => 'waiting']);
    }

    public function test_suspended_student_cannot_request(): void
    {
        Sanctum::actingAs($this->librarian);
        $this->postJson("/api/staff/students/{$this->student->id}/block", ['reason' => 'x'])->assertOk();
        $this->requestBook($this->book())->assertStatus(422);
    }

    public function test_fine_at_limit_blocks_request(): void
    {
        $this->returnLate(20);
        $this->assertDatabaseHas('fines', ['user_id' => $this->student->id, 'amount' => 20000]);
        $this->requestBook($this->book())->assertStatus(422);
    }

    public function test_student_sees_reject_reason(): void
    {
        $id = $this->requestBook($this->book())->assertCreated()->json('id');
        Sanctum::actingAs($this->librarian);
        $this->postJson("/api/staff/borrow-requests/$id/reject", ['reason' => 'damaged'])->assertOk();
        Sanctum::actingAs($this->student);
        $this->getJson('/api/student/borrow-requests')->assertOk()->assertSee('damaged');
    }

    public function test_late_return_is_fined_per_day(): void
    {
        $this->returnLate(3);
        $this->assertDatabaseHas('fines', ['user_id' => $this->student->id, 'amount' => 3000]);
    }
}
