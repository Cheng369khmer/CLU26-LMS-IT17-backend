<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class LibrarianController extends Controller
{
    public function students(Request $request)
    {
        $like = $this->like($request);

        return response()->json(['data' => DB::table('users as u')
            ->join('roles as r', 'r.id', '=', 'u.role_id')
            ->leftJoin('students as s', 's.user_id', '=', 'u.id')
            ->where('r.name', 'student')
            ->when($like, fn ($q) => $q->where(fn ($w) => $w->where('u.full_name', 'like', $like)
                ->orWhere('u.email', 'like', $like)->orWhere('s.student_card_no', 'like', $like)))
            ->select('u.id', 'u.full_name', 'u.email', 'u.phone', 'u.status', 's.student_card_no', 's.faculty')
            ->selectRaw('(SELECT COUNT(*) FROM loans WHERE loans.user_id = u.id AND return_date IS NULL) as open_loans')
            ->selectRaw("(SELECT COALESCE(SUM(amount), 0) FROM fines WHERE fines.user_id = u.id AND status = 'unpaid') as unpaid")
            ->orderBy('u.full_name')->limit(100)->get()]);
    }

    public function studentLoans(int $id)
    {
        return response()->json(['data' => DB::table('loans as l')
            ->join('book_copies as c', 'c.id', '=', 'l.copy_id')
            ->join('books as b', 'b.id', '=', 'c.book_id')
            ->where('l.user_id', $id)->orderByDesc('l.id')->limit(50)
            ->get(['l.id', 'b.title', 'l.loan_date', 'l.due_date', 'l.return_date'])]);
    }

    public function fines(Request $request)
    {
        $status = $request->validate(['status' => 'required|in:unpaid,paid,waived'])['status'];
        $like = $this->like($request);
        $query = DB::table('fines as f')
            ->join('users as u', 'u.id', '=', 'f.user_id')
            ->where('f.status', $status)
            ->when($like, fn ($q) => $q->where('u.full_name', 'like', $like));

        return response()->json([
            'total' => (float) (clone $query)->sum('f.amount'),
            'data' => $query->orderByDesc('f.id')->limit(200)
                ->get(['f.id', 'u.full_name', 'f.amount', 'f.reason', 'f.paid_at']),
        ]);
    }

    /** action is "pay" or "waive". Only an unpaid fine can change. */
    public function settleFine(int $id, string $action)
    {
        $changed = DB::table('fines')->where('id', $id)->where('status', 'unpaid')->update($action === 'pay'
            ? ['status' => 'paid', 'paid_at' => now('Asia/Phnom_Penh')]
            : ['status' => 'waived']);
        abort_unless($changed, 422, 'This fine is already settled.');

        return response()->json(['ok' => true]);
    }

    public function authors(Request $request)
    {
        $like = $this->like($request);

        return response()->json(['data' => DB::table('authors')
            ->when($like, fn ($q) => $q->where('name', 'like', $like))
            ->orderBy('name')->get(['id', 'name', 'bio'])]);
    }

    public function saveAuthor(Request $request, ?int $id = null)
    {
        $data = $request->validate(['name' => 'required|string|max:150', 'bio' => 'nullable|string|max:2000']);
        abort_if($id && ! DB::table('authors')->where('id', $id)->exists(), 404, 'Author not found.');
        $id ? DB::table('authors')->where('id', $id)->update($data) : DB::table('authors')->insert($data);

        return response()->json(['ok' => true], $id ? 200 : 201);
    }

    public function deleteAuthor(int $id)
    {
        abort_if(DB::table('book_authors')->where('author_id', $id)->exists(), 422, 'This author still has books.');
        DB::table('authors')->where('id', $id)->delete();

        return response()->json(['ok' => true]);
    }

    public function digitalBooks(Request $request)
    {
        $like = $this->like($request);

        return response()->json(['data' => DB::table('digital_books')
            ->when($like, fn ($q) => $q->where('title', 'like', $like))
            ->orderByDesc('id')->get(['id', 'title', 'file_type', 'access_level', 'created_at'])]);
    }

    public function storeDigitalBook(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'access_level' => 'required|in:public,members',
            'file' => 'required|file|mimes:pdf,epub|max:51200',
            'cover_image' => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
        ]);
        $file = $request->file('file');
        // Private disk: the file is only reachable through the download route.
        $path = $file->store('digital-books', 'local');

        $cover = $request->file('cover_image')?->store('books/covers', 'public');

        DB::table('digital_books')->insert([
            'cover_url' => $cover ? asset('storage/' . $cover) : null,
            'title' => $data['title'], 'access_level' => $data['access_level'], 'file_url' => $path,
            'file_type' => strtolower($file->getClientOriginalExtension()) === 'epub' ? 'epub' : 'pdf',
        ]);

        return response()->json(['ok' => true], 201);
    }

    public function downloadDigitalBook(int $id)
{
    $book = DB::table('digital_books')->where('id', $id)->first();

    /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
    $disk = Storage::disk('local');

    abort_unless($book && $disk->exists($book->file_url), 404, 'File not found.');

    return $disk->download($book->file_url, "book-$id.{$book->file_type}");
}

    public function deleteDigitalBook(int $id)
    {
        $book = DB::table('digital_books')->where('id', $id)->first();
        abort_unless($book, 404);
        Storage::disk('local')->delete($book->file_url);
        DB::table('digital_books')->where('id', $id)->delete();

        return response()->json(['ok' => true]);
    }

    private function like(Request $request): ?string
    {
        $q = $request->validate(['q' => 'nullable|string|max:100'])['q'] ?? null;

        return filled($q) ? '%' . addcslashes($q, '%_\\') . '%' : null;
    }
}
