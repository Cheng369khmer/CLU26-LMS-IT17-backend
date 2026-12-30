<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CategoryController extends Controller
{
    private function active(string $table)
    {
        $q = DB::table($table);
        return Schema::hasColumn($table, 'deleted_at') ? $q->whereNull('deleted_at') : $q;
    }

    public function index()
    {
        return response()->json(['data' => $this->active('categories')->orderBy('name_en')->get(['id', 'name_en', 'name_kh'])]);
    }

    public function update(Request $request, int $id)
    {
        $data = $request->validate(['name_en' => 'required|string|max:150', 'name_kh' => 'nullable|string|max:150']);
        abort_unless($this->active('categories')->where('id', $id)->exists(), 404);
        abort_if($this->active('categories')->where('name_en', $data['name_en'])->where('id', '!=', $id)->exists(), 422, 'This category name already exists.');
        DB::table('categories')->where('id', $id)->update($data);

        return response()->json(['success' => true]);
    }

    public function destroy(int $id)
    {
        abort_if($this->active('books')->where('category_id', $id)->exists(), 422, 'This category still has books. Move them first.');
        $query = DB::table('categories')->where('id', $id);
        Schema::hasColumn('categories', 'deleted_at') ? $query->update(['deleted_at' => now()]) : $query->delete();

        return response()->json(['success' => true]);
    }
}
