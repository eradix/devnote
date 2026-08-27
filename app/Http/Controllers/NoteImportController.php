<?php

namespace App\Http\Controllers;

use App\Models\Note;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class NoteImportController extends Controller
{
    /**
     * Validation shared by the bulk import and the single-file replace.
     *
     * 'extensions' checks the filename. 'mimes' must NOT be used here: it sniffs the
     * file's *contents*, and a Markdown note containing an HTML or XML code block is
     * detected as text/html and rejected, even though it is a perfectly ordinary .md
     * file. Content sniffing is meaningless for Markdown, which is plain text that may
     * quote any other format.
     */
    private const FILE_RULES = ['file', 'extensions:md,markdown,txt', 'max:2048'];

    public function create(): View
    {
        return view('notes.import');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            // PHP's own max_file_uploads is 20, and anything beyond that is dropped
            // silently rather than reported, so the limit here matches it.
            'files' => ['required', 'array', 'max:20'],
            'files.*' => self::FILE_RULES,
            'update_existing' => ['nullable', 'boolean'],
        ], [
            'files.required' => 'Choose at least one .md, .markdown or .txt file to import.',
            'files.max' => 'You can import up to 20 files at a time.',
            'files.*.extensions' => 'Only .md, .markdown and .txt files can be imported.',
            'files.*.max' => 'Each file must be 2 MB or smaller.',
            'files.*.file' => 'That upload did not arrive intact — try again.',
        ]);

        $updateExisting = $request->boolean('update_existing');

        $created = 0;
        $updated = 0;
        $skipped = [];

        DB::transaction(function () use ($request, $updateExisting, &$created, &$updated, &$skipped) {
            foreach ($request->file('files') as $file) {
                $parsed = $this->parseMarkdownFile($file);

                if ($parsed === null) {
                    $skipped[] = $file->getClientOriginalName();

                    continue;
                }

                [$title, $body] = $parsed;

                $existing = Note::where('user_id', $request->user()->id)
                    ->where('title', $title)
                    ->first();

                // Re-importing a file you have edited elsewhere should refresh the note
                // it came from, not leave you with "Notes" and "Notes (2)" side by side.
                if ($updateExisting && $existing) {
                    $existing->body_md = $body;
                    $existing->body_html = NoteController::render($body);
                    $existing->save();

                    $updated++;

                    continue;
                }

                // Otherwise two files can carry the same heading, so disambiguate rather
                // than silently ending up with three notes all called "Notes".
                $base = $title;
                $suffix = 2;
                while (Note::where('user_id', $request->user()->id)->where('title', $title)->exists()) {
                    $title = $base.' ('.$suffix.')';
                    $suffix++;
                }

                $note = new Note(['title' => $title, 'body_md' => $body]);
                $note->user_id = $request->user()->id;
                $note->body_html = NoteController::render($body);
                $note->save();

                $created++;
            }
        });

        return redirect()->route('notes.index')
            ->with('status', $this->summarise($created, $updated, $skipped));
    }

    /**
     * Replaces one note's body with the contents of an uploaded file.
     *
     * This is the "I edited the .md elsewhere, pull it back in" path. It overwrites the
     * note in place, so the note keeps its URL, its tags and its pinned state.
     */
    public function replace(Request $request, Note $note): RedirectResponse
    {
        abort_unless($note->user_id === $request->user()->id, 404);

        $request->validate([
            'file' => array_merge(['required'], self::FILE_RULES),
            'update_title' => ['nullable', 'boolean'],
        ], [
            'file.required' => 'Choose a .md, .markdown or .txt file to replace this note with.',
            'file.extensions' => 'Only .md, .markdown and .txt files can be imported.',
            'file.max' => 'The file must be 2 MB or smaller.',
        ]);

        $parsed = $this->parseMarkdownFile($request->file('file'));

        if ($parsed === null) {
            return back()->withErrors([
                'file' => 'That file is not readable text, so the note was left unchanged.',
            ]);
        }

        [$title, $body] = $parsed;

        $note->body_md = $body;
        $note->body_html = NoteController::render($body);

        // Only rename when the file actually carried a heading and the user asked for
        // it -- otherwise a file named "export (1).md" would rewrite a good title.
        $renamed = false;
        if ($request->boolean('update_title') && $title !== $note->title) {
            $note->title = $title;
            $renamed = true;
        }

        $note->save();

        $message = 'Replaced this note from '.$request->file('file')->getClientOriginalName().'.';
        if ($renamed) {
            $message .= ' Title updated to “'.$note->title.'”.';
        }

        return redirect()->route('notes.edit', $note)->with('status', $message);
    }

    /**
     * Reads an uploaded Markdown file into [title, body], or null if it is not text.
     *
     * --- seam: this is the parser, and the obvious first thing to extract ---
     */
    private function parseMarkdownFile(UploadedFile $file): ?array
    {
        $raw = file_get_contents($file->getRealPath());

        // Since validation trusts the filename, check here that what arrived is
        // actually text before storing it as a note body.
        if ($raw === false || ! mb_check_encoding($raw, 'UTF-8')) {
            return null;
        }

        // Strip a UTF-8 BOM and normalise Windows / classic-Mac line endings, otherwise
        // a leading "\xEF\xBB\xBF#" stops the heading below matching.
        $body = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
        $body = str_replace(["\r\n", "\r"], "\n", $body);

        $title = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);

        // Title comes from the first level-1 heading if the file opens with one, and
        // that line is then dropped so it is not repeated in the body.
        $lines = explode("\n", $body);
        foreach ($lines as $index => $line) {
            if (trim($line) === '') {
                continue;
            }

            if (preg_match('/^#\s+(.+?)\s*$/', $line, $matches)) {
                $title = $matches[1];
                unset($lines[$index]);
                $body = ltrim(implode("\n", $lines), "\n");
            }

            break; // Only the first non-empty line is ever considered.
        }

        return [Str::limit(trim($title) ?: 'Untitled', 250, ''), $body];
    }

    private function summarise(int $created, int $updated, array $skipped): string
    {
        $parts = [];

        if ($created > 0) {
            $parts[] = $created.' '.Str::plural('note', $created).' imported';
        }

        if ($updated > 0) {
            $parts[] = $updated.' updated';
        }

        $message = $parts === [] ? 'Nothing was imported.' : ucfirst(implode(', ', $parts)).'.';

        if ($skipped !== []) {
            $message .= ' Skipped (not readable text): '.implode(', ', $skipped).'.';
        }

        return $message;
    }
}
