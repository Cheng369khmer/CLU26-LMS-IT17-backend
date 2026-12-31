<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class PortalController extends Controller
{
    private function ok($data = null)
    {
        return response()->json(['success' => true, 'data' => $data]);
    }

    public function reservations(Request $r)
    {
        return $this->ok(DB::table('reservations as x')->join('books as b', 'b.id', '=', 'x.book_id')
            ->where('x.user_id', $r->user()->id)->orderByDesc('x.id')
            ->get(['x.id', 'b.title', 'x.status', 'x.created_at', 'x.reject_reason']));
    }

    public function cancel(Request $r, int $id)
    {
        $n = DB::table('reservations')->where('id', $id)->where('user_id', $r->user()->id)
            ->whereIn('status', ['waiting', 'ready'])->update(['status' => 'cancelled']);
        abort_unless($n, 422, 'This reservation cannot be cancelled.');

        return $this->ok();
    }

    public function fines(Request $r)
    {
        return $this->ok(DB::table('fines')->where('user_id', $r->user()->id)->orderByDesc('id')
            ->get(['id', 'amount', 'reason', 'status', 'paid_at']));
    }

    public function password(Request $r)
    {
        $d = $r->validate(['current_password' => 'required|string', 'password' => 'required|string|min:8|confirmed']);
        abort_unless(Hash::check($d['current_password'], $r->user()->password_hash), 422, 'Current password is wrong.');
        DB::table('users')->where('id', $r->user()->id)->update(['password_hash' => Hash::make($d['password'])]);

        return $this->ok();
    }

    public function loginHistory()
    {
        return $this->ok(DB::table('login_history as h')->leftJoin('users as u', 'u.id', '=', 'h.user_id')
            ->orderByDesc('h.id')->limit(500)
            ->get(['h.id', 'u.full_name as user_name', 'h.email_attempted', 'h.ip_address', 'h.status', 'h.created_at']));
    }

    public function settings()
    {
        return $this->ok(DB::table('settings')->where('value_type', 'int')->orderBy('setting_key')->get(['setting_key', 'setting_value', 'description']));
    }

    public function saveSettings(Request $r)
    {
        $d = $r->validate(['settings' => 'required|array', 'settings.*' => 'required|integer|min:0|max:1000000']);
        foreach ($d['settings'] as $key => $value) {
            DB::table('settings')->where('setting_key', $key)->where('value_type', 'int')
                ->update(['setting_value' => $value, 'updated_by' => $r->user()->id]);
        }

        return $this->ok();
    }

    public function announcements()
    {
        return $this->ok(DB::table('announcements')->orderByDesc('id')->get(['id', 'title', 'body', 'audience', 'status']));
    }

    public function addAnnouncement(Request $r)
    {
        $d = $r->validate([
            'title' => 'required|string|max:200', 'body' => 'required|string|max:5000',
            'audience' => 'required|in:all,student,librarian', 'status' => 'required|in:draft,published',
        ]);
        DB::table('announcements')->insert($d + ['created_by' => $r->user()->id]);

        return $this->ok();
    }

    public function deleteAnnouncement(int $id)
    {
        DB::table('announcements')->where('id', $id)->delete();

        return $this->ok();
    }

    public function updateAnnouncement(Request $r, int $id)
    {
        DB::table('announcements')->where('id', $id)->update($r->validate([
            'title' => 'required|string|max:200', 'body' => 'required|string|max:5000',
            'audience' => 'required|in:all,student,librarian', 'status' => 'required|in:draft,published',
        ]));

        return $this->ok();
    }

    public function notifications(Request $r)
    {
        $role = DB::table('roles')->where('id', $r->user()->role_id)->value('name');

        return $this->ok(DB::table('announcements')->where('status', 'published')
            ->when($role !== 'admin', fn ($q) => $q->whereIn('audience', ['all', $role]))
            ->orderByDesc('id')->limit(5)->get(['id', 'title', 'body']));
    }

    public function backups()
    {
        $disk = Storage::disk('local');

        return $this->ok(collect($disk->files('backups'))->sortDesc()->values()
            ->map(fn ($f) => ['name' => basename($f), 'size' => $disk->size($f)]));
    }

    private const BACKUP_TABLES = ['roles', 'users', 'students', 'categories', 'authors', 'books', 'book_authors',
        'book_copies', 'loans', 'fines', 'reservations', 'borrow_requests', 'settings', 'announcements', 'digital_books'];

    private function writeBackup(string $suffix = ''): void
    {
        $data = [];
        foreach (self::BACKUP_TABLES as $table) {
            if (Schema::hasTable($table)) {
                $data[$table] = DB::table($table)->get();
            }
        }
        Storage::disk('local')->put('backups/backup_'.now('Asia/Phnom_Penh')->format('Y-m-d_His').$suffix.'.json', json_encode($data));
    }

    /** Data export of the library tables. */
    public function createBackup()
    {
        $this->writeBackup();

        return $this->ok();
    }

    /** Replaces the library tables with a backup. A safety copy of the current data is written first. */
    public function restoreBackup(Request $r, string $name)
    {
        $r->validate(['password' => 'required|string']);
        abort_unless(Hash::check($r->input('password'), $r->user()->password_hash), 422, 'Password is wrong.');
        abort_unless(preg_match('/^backup_[0-9_-]+\.json$/', $name), 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists("backups/$name"), 404);

        $data = json_decode($disk->get("backups/$name"), true);
        abort_unless(is_array($data) && ! empty($data['users']) && ! empty($data['roles']), 422, 'This backup file is not valid.');
        // The admin who restores must still exist afterwards.
        abort_unless(collect($data['users'])->contains(fn ($u) => $u['id'] == $r->user()->id && $u['role_id'] == 1), 422,
            'Your admin account is not in this backup.');

        $this->writeBackup('_0');

        Schema::disableForeignKeyConstraints();
        try {
            DB::transaction(function () use ($data) {
                foreach (self::BACKUP_TABLES as $table) {
                    if (! array_key_exists($table, $data) || ! Schema::hasTable($table)) {
                        continue;
                    }
                    DB::table($table)->delete();
                    foreach (array_chunk($data[$table], 100) as $rows) {
                        DB::table($table)->insert($rows);
                    }
                }
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        DB::table('activity_logs')->insert([
            'user_id' => $r->user()->id, 'action' => 'backup.restored', 'entity' => $name,
            'ip_address' => $r->ip(), 'created_at' => now(),
        ]);

        return $this->ok();
    }

    public function downloadBackup(string $name)
    {
        abort_unless(preg_match('/^backup_[0-9_-]+\.json$/', $name), 404);
        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('local');
        abort_unless($disk->exists("backups/$name"), 404);

        return $disk->download("backups/$name");
    }
}
