<?php

namespace App\Http\Controllers;

use App\Models\Note;
use App\Models\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class NoteController extends Controller
{
    /**
     * CommonMark settings used everywhere a note is rendered.
     *
     * 'escape' means a stray <div> you typed outside a code fence shows up as text
     * instead of becoming real markup -- safe, but nothing you wrote disappears.
     */
    public const MARKDOWN_OPTIONS = [
        'html_input' => 'escape',
        'allow_unsafe_links' => false,
    ];

    /**
     * The one place a note's Markdown becomes HTML.
     *
     * Markdown has no syntax for coloured text, so ==highlight== is added here on top
     * of standard CommonMark -- it is what Obsidian and Notion use, so it is the thing
     * people reach for. It is applied after rendering rather than before, because
     * rewriting the raw Markdown first would also rewrite text inside code fences.
     */
    public static function render(?string $markdown): string
    {
        $html = Str::markdown($markdown ?? '', self::MARKDOWN_OPTIONS);

        // Split the HTML so that <pre> and <code> regions land on odd indexes, then
        // leave those untouched. That way a note explaining == syntax still shows it
        // literally instead of highlighting its own example.
        $segments = preg_split(
            '/(<pre\b[\s\S]*?<\/pre>|<code\b[\s\S]*?<\/code>)/i',
            $html,
            -1,
            PREG_SPLIT_DELIM_CAPTURE
        );

        foreach ($segments as $index => $segment) {
            if ($index % 2 === 1) {
                continue;
            }

            $segments[$index] = preg_replace('/==(?=\S)(.+?)(?<=\S)==/s', '<mark>$1</mark>', $segment);
        }

        return implode('', $segments);
    }

    public function index(Request $request): View|Response
    {
        $search = trim((string) $request->query('q', ''));
        $tagSlug = trim((string) $request->query('tag', ''));

        $notes = Note::query()
            ->select('notes.*')
            ->where('notes.user_id', $request->user()->id)
            ->whereNull('notes.archived_at');

        if ($search !== '') {
            // Boolean-mode operators (+ - > < ( ) ~ * " @) are stripped out of each
            // word, so a bare quote or asterisk from the search box just searches for
            // that word literally instead of being a query-syntax error.
            $terms = preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY);
            $lastIndex = count($terms) - 1;

            $clauses = [];
            foreach ($terms as $index => $term) {
                $word = preg_replace('/[+\-><()~*"@]/', '', $term);

                if ($word === '') {
                    continue;
                }

                // The word being typed is matched as a prefix, so "prox" already finds
                // "proxy_pass". Without this, live search shows "Nothing matched" on
                // every keystroke until the word happens to be complete. Only the last
                // term gets it: earlier words are finished and should match exactly.
                $clauses[] = '+'.$word.($index === $lastIndex ? '*' : '');
            }

            if ($clauses !== []) {
                $query = implode(' ', $clauses);

                $notes->whereRaw('MATCH(notes.title, notes.body_md) AGAINST (? IN BOOLEAN MODE)', [$query])
                    ->orderByRaw('MATCH(notes.title, notes.body_md) AGAINST (? IN BOOLEAN MODE) DESC', [$query]);
            }
        } else {
            $notes->orderByDesc('notes.pinned')->orderByDesc('notes.updated_at');
        }

        if ($tagSlug !== '') {
            $notes->whereHas('tags', fn ($query) => $query->where('tags.slug', $tagSlug));
        }

        $results = $notes->with('tags')->paginate(20)->withQueryString();

        // Live search asks for just the list fragment and swaps it in, so the rest of
        // the page -- header, tag chips, sidebar -- is not re-rendered or re-sent.
        if ($request->boolean('partial')) {
            return response()->view('notes._list', [
                'notes' => $results,
                'search' => $search,
            ]);
        }

        return view('notes.index', [
            'notes' => $results,
            'search' => $search,
            'tagSlug' => $tagSlug,
            'tags' => Tag::where('user_id', $request->user()->id)->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('notes.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body_md' => ['nullable', 'string'],
        ]);

        $note = new Note($validated);
        $note->user_id = $request->user()->id;
        $note->body_html = self::render($validated['body_md'] ?? '');
        $note->save();

        return redirect()->route('notes.edit', $note)->with('status', 'Note created.');
    }

    public function show(Request $request, Note $note): View
    {
        abort_unless($note->user_id === $request->user()->id, 404);

        return view('notes.show', ['note' => $note->load('tags')]);
    }

    public function edit(Request $request, Note $note): View
    {
        abort_unless($note->user_id === $request->user()->id, 404);

        return view('notes.edit', [
            'note' => $note->load('tags'),
            'allTags' => Tag::where('user_id', $request->user()->id)->orderBy('name')->get(),
        ]);
    }

    /**
     * Handles both the normal form submit and the editor's debounced autosave --
     * the autosave sends the same PATCH, it just asks for JSON back.
     */
    public function update(Request $request, Note $note): RedirectResponse|JsonResponse
    {
        abort_unless($note->user_id === $request->user()->id, 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body_md' => ['nullable', 'string'],
            'pinned' => ['nullable', 'boolean'],
            'tags' => ['nullable', 'string', 'max:500'],
        ]);

        $note->fill($validated);
        $note->body_html = self::render($validated['body_md'] ?? '');
        $note->pinned = $request->boolean('pinned');
        $note->save();

        // --- seam: tag syncing below is the obvious first thing to extract ---
        if ($request->has('tags')) {
            $tagIds = [];

            foreach (preg_split('/,/', (string) $validated['tags'], -1, PREG_SPLIT_NO_EMPTY) as $name) {
                $name = trim($name);

                if ($name === '') {
                    continue;
                }

                $slug = Str::slug($name);

                // Not firstOrCreate(): 'user_id' is absent from the Tag model's
                // #[Fillable] list, so mass assignment would quietly drop it and the
                // insert would fail the NOT NULL constraint. Assigned directly instead.
                $tag = Tag::where('user_id', $request->user()->id)->where('slug', $slug)->first();

                if (! $tag) {
                    $tag = new Tag(['name' => $name, 'slug' => $slug]);
                    $tag->user_id = $request->user()->id;
                    $tag->save();
                }

                $tagIds[] = $tag->id;
            }

            $note->tags()->sync($tagIds);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'saved_at' => $note->updated_at->toIso8601String(),
                'html' => $note->body_html,
            ]);
        }

        return redirect()->route('notes.edit', $note)->with('status', 'Saved.');
    }

    public function destroy(Request $request, Note $note): RedirectResponse
    {
        abort_unless($note->user_id === $request->user()->id, 404);

        $note->delete();

        return redirect()->route('notes.index')->with('status', 'Note deleted.');
    }

    /**
     * Renders Markdown for the live preview pane. The editor calls this instead of
     * rendering in the browser so that preview and saved output can never disagree.
     */
    public function preview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'body_md' => ['nullable', 'string'],
        ]);

        return response()->json([
            'html' => self::render($validated['body_md'] ?? ''),
        ]);
    }
}
