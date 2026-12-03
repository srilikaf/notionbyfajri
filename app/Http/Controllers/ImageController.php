<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\Http\Request;

class ImageController extends Controller
{
    public function store(Request $request, Page $page)
    {
        abort_unless((int) $page->user_id === (int) $request->user()->id, 403);

        $request->validate(['image' => 'required|image|max:2048']);

        $path = $request->file('image')->store('images', 'public');

        return response()->json([
            'success' => 1,
            'file'    => ['url' => '/storage/'.$path],
        ]);
    }
}