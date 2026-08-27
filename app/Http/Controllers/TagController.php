<?php

namespace App\Http\Controllers;

use App\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TagController extends Controller
{
    public function index(Request $request): View
    {
        $tags = Tag::where('user_id', $request->user()->id)
            ->withCount('notes')
            ->orderBy('name')
            ->get();

        return view('tags.index', ['tags' => $tags]);
    }

    /**
     * Deletes the tag itself, not just its use on a note.
     *
     * Rows in note_tag go with it via the cascade on the pivot's foreign key -- SQLite
     * only honours that with PRAGMA foreign_keys on, which Laravel sets for every
     * connection. The notes themselves are untouched.
     */
    public function destroy(Request $request, Tag $tag): RedirectResponse
    {
        abort_unless($tag->user_id === $request->user()->id, 404);

        $name = $tag->name;
        $tag->delete();

        return redirect()->route('tags.index')->with('status', "Deleted the tag “{$name}”.");
    }

    /**
     * Clears out tags that are no longer on any note -- typos and abandoned ideas.
     */
    public function destroyUnused(Request $request): RedirectResponse
    {
        $unused = Tag::where('user_id', $request->user()->id)
            ->whereDoesntHave('notes')
            ->get();

        foreach ($unused as $tag) {
            $tag->delete();
        }

        $count = $unused->count();

        return redirect()->route('tags.index')->with(
            'status',
            $count === 0 ? 'There were no unused tags.' : "Removed {$count} unused ".\Illuminate\Support\Str::plural('tag', $count).'.'
        );
    }
}
