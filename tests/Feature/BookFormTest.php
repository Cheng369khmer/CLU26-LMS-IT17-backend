<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
class BookFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_librarian_book_rules(): void
    {
        $cat = DB::table('categories')->insertGetId(['name_en' => 'Test category', 'slug' => 'test-category']);
        $student = User::factory()->create(['role_id' => 3]);
        foreach ([1 => '9780132350884', 2 => '9781492078005'] as $role => $isbn) {
            Sanctum::actingAs(User::factory()->create(['role_id' => $role]));
            $base = ['title' => 'T', 'author' => 'A', 'total_copies' => 2, 'isbn' => $isbn, 'category_id' => $cat, 'is_borrowable' => 0, 'edition' => '1st', 'pages' => 10, 'language' => 'Khmer'];
            $this->postJson('/api/staff/books', ['isbn' => '12345'] + $base)->assertStatus(422)->assertJsonValidationErrors('isbn');
            $this->postJson('/api/staff/books', ['category_id' => ''] + $base)->assertStatus(422)->assertJsonValidationErrors('category_id');
            $id = $this->postJson('/api/staff/books', ['isbn' => substr($isbn, 0, 3).'-'.substr($isbn, 3)] + $base)->assertCreated()->json('data.id');
            $this->assertDatabaseHas('books', ['id' => $id, 'isbn' => $isbn, 'edition' => '1st', 'pages' => 10]);
            $this->postJson('/api/staff/circulation/issue', ['user_id' => $student->id, 'book_id' => $id])->assertStatus(422);
            $this->putJson("/api/staff/books/$id", ['available_copies' => 2, 'is_borrowable' => 1] + $base)->assertOk();
            $this->postJson('/api/staff/circulation/issue', ['user_id' => $student->id, 'book_id' => $id])->assertCreated();
            $this->deleteJson("/api/staff/books/$id")->assertStatus(422);
        }
    }
}
