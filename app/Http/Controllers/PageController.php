<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PageController extends Controller
{
    public function index()
    {
        return view('pages.index');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'parent_id' => [
                'nullable',
                Rule::exists('pages', 'id')
                    ->where('user_id', $request->user()->id)
                    ->whereNull('deleted_at'),
            ],
        ]);

        $page = $request->user()->pages()->create($data);

        return redirect()->route('pages.show', $page);
    }

    public function show(Request $request, Page $page)
    {
        $this->checkOwner($request, $page);

        return view('pages.show', compact('page'));
    }

    public function update(Request $request, Page $page)
    {
        $this->checkOwner($request, $page);

        $data = $request->validate([
            'icon'    => 'nullable|string|max:16',
            'title'   => 'nullable|string|max:255',
            'content' => 'nullable|string',
        ]);

        $data['icon'] = $data['icon'] ?? '📄';
        $data['title'] = $data['title'] ?? 'Tanpa Judul';

        $page->update($data);

        if ($request->expectsJson()) {
            return response()->json(['saved' => true]);
        }

        return back();
    }

    public function destroy(Request $request, Page $page)
    {
        $this->checkOwner($request, $page);
        $page->delete();

        return redirect()->route('pages.index');
    }

    public function favorite(Request $request, Page $page)
    {
        $this->checkOwner($request, $page);
        $page->update(['is_favorite' => ! $page->is_favorite]);

        return back();
    }

    public function search(Request $request)
    {
        $q = trim((string) $request->query('q'));

        $results = $q === '' ? collect() : $request->user()->pages()
            ->where(fn ($query) => $query
                ->where('title', 'like', "%{$q}%")
                ->orWhere('content', 'like', "%{$q}%"))
            ->latest('updated_at')
            ->get();

        return view('pages.search', compact('q', 'results'));
    }

    public function trash(Request $request)
    {
        $trashed = $request->user()->pages()->onlyTrashed()->latest('deleted_at')->get();
        $ids = $trashed->pluck('id');

        // sub-halaman ikut induknya, jadi cukup tampilkan induknya
        $pages = $trashed->reject(fn ($page) => $ids->contains($page->parent_id));

        return view('pages.trash', compact('pages'));
    }

    public function restore(Request $request, int $id)
    {
        $request->user()->pages()->onlyTrashed()->findOrFail($id)->restoreWithChildren();

        return back();
    }

    public function forceDelete(Request $request, int $id)
    {
        $request->user()->pages()->onlyTrashed()->findOrFail($id)->forceDelete();

        return back();
    }

    public function updateCover(Request $request, Page $page)
    {
        $this->checkOwner($request, $page);
        $request->validate(['cover' => 'required|image|max:2048']);

        $old = $page->cover;
        $page->forceFill([
            'cover' => $request->file('cover')->store('covers', 'public'),
        ])->save();

        if ($old) {
            Storage::disk('public')->delete($old);
        }

        return back();
    }

    public function destroyCover(Request $request, Page $page)
    {
        $this->checkOwner($request, $page);

        if ($page->cover) {
            Storage::disk('public')->delete($page->cover);
            $page->forceFill(['cover' => null])->save();
        }

        return back();
    }

    private function checkOwner(Request $request, Page $page): void
    {
        abort_unless((int) $page->user_id === (int) $request->user()->id, 403);
    }
}