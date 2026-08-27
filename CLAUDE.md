# devnotes

A Markdown note-taking app for a web developer. Notes are written in Markdown, can be
**imported** from `.md` / `.txt` files, and **exported** back out as `.md`, PDF, or a zip
of every note — so the archive is never trapped inside the app.

## Architecture constraint — read this before writing any code

**All logic lives in controllers.** This project deliberately does not use:

- Form Request classes — validation is inline via `$request->validate([...])`
- Action / Service / Repository classes
- Model query scopes for anything the controller could express directly

This is not an oversight and should not be "cleaned up". The owner is learning the Laravel
request flow and wants the whole `route → controller → model → view` path visible in one
place; **he** does the refactoring into Form Requests and Actions himself, as the exercise.

Where a controller method grows long enough that extraction is the obvious next step, leave
the code in place and mark the spot with a `// --- seam: ... ---` comment. There are
several already, in `NoteController@update`, `NoteImportController@store` and
`NoteExportController@all`.

## Stack

Laravel 13 · SQLite · Blade + vanilla JS (no Livewire, no starter kit) · Tailwind v4 via Vite ·
league/commonmark · barryvdh/laravel-dompdf · Pest

## Layout

| Path | What |
|---|---|
| `app/Http/Controllers/AuthController.php` | Hand-written login / register / logout |
| `app/Http/Controllers/NoteController.php` | CRUD, FTS5 search, tag sync, Markdown preview |
| `app/Http/Controllers/NoteImportController.php` | `.md` upload → parse → notes |
| `app/Http/Controllers/NoteExportController.php` | `.md`, PDF, zip-all |
| `resources/views/notes/edit.blade.php` | Split-pane editor + debounced autosave |
| `resources/views/notes/pdf.blade.php` | dompdf-only view, plain CSS, no Tailwind |
| `database/migrations/*_create_notes_fts_table.php` | FTS5 virtual table + sync triggers |

## Things that will bite you

- **Markdown is rendered server-side only.** `NoteController::MARKDOWN_OPTIONS` is the single
  source of truth; the editor's preview pane calls `POST /notes/preview` rather than rendering
  in the browser, so preview and stored HTML cannot drift. Keep it that way.
- **`html_input => 'escape'`** is what stops a pasted `<script>` becoming real markup, since
  `body_html` is printed with `{!! !!}`. Do not relax it.
- **FTS5 sync is done by three SQL triggers**, not by Eloquent. The `AFTER DELETE` and
  `AFTER UPDATE` triggers must insert a `'delete'` command row before reinserting, or the
  index silently rots. See the migration's comments.
- **Search input must be escaped for FTS5** — each word is wrapped in double quotes in
  `NoteController@index`. Without it a stray `"` or `*` from the search box is a SQL error.
- **`user_id` is not in `Tag`'s `#[Fillable]`**, so `Tag::firstOrCreate()` silently drops it
  and the insert fails on NOT NULL. Assign it directly (`NoteController@update` does).
- **Every controller method scopes by `auth()->id()`** and `abort_unless(...)`s on ownership.
  With no policies in the codebase, that scoping is the only thing separating users.
- **Import validates with `mimes:` not `mimetypes:`** — browsers report `.md` as `text/plain`,
  `text/markdown` or `application/octet-stream` depending on the OS.
- **`notes/create` and `notes/preview` routes are declared before `notes/{note}`**, or the
  wildcard swallows them and tries to resolve "create" as a ULID.

## Commands

```sh
php artisan serve          # app  (port 8000 was occupied during setup; 8010 works)
npm run dev                # vite watch;  npm run build for a one-off
php artisan test           # 35 Pest tests
php artisan migrate:fresh  # rebuilds the FTS table and triggers too
```

## Not built yet (v2)

`[[Wikilinks]]` + backlinks, code-block extraction with `lang:` filtered search, YAML front
matter on import/export, Cmd+K palette. The schema leaves room: wikilinks need a `note_links`
table, code blocks a `code_blocks` table, both populated from a `Note::saving()` hook.
