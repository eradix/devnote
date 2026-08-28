# devnotes — working notes

A Markdown note app: write, import `.md`, search, tag, export to `.md`/PDF.
See `README.md` for what it does and how to run it, `TODO.md` for what is not built.

## Architecture constraint — read this before writing any code

**All logic lives in controllers.** This project deliberately does not use:

- Form Request classes — validation is inline via `$request->validate([...])`
- Action / Service / Repository classes
- Model query scopes for anything the controller could express directly

This is not an oversight and must not be "cleaned up". The owner is learning the Laravel
request flow and wants the whole `route → controller → model → view` path visible in one
place; **he** does the refactoring into Form Requests and Actions himself, as the exercise.

Where a method grows long enough that extraction is the obvious next step, leave the code
in place and mark the spot with a `// --- seam: ... ---` comment. Several exist already in
`NoteController@update`, `NoteImportController` and `NoteExportController`.

Private helper methods *on the same controller* are fine — `NoteImportController::parseMarkdownFile()`
and `NoteExportController::downloadNames()` are shared by two actions each. A separate class
is not.

## Stack

Laravel 13.29 · MySQL 8 · Blade + vanilla JS (no Livewire, no starter kit) · Tailwind v4 via
Vite · league/commonmark · barryvdh/laravel-dompdf 3.1 · Pest 5 · highlight.js from CDN

PHP 8.4+ is a hard floor, not just what `composer.json` happens to say: Laravel 13 pulls in
Symfony 8, which dropped PHP 8.3. Don't drop `composer.json`'s `"php"` constraint back to
`^8.3` without also re-locking to older Symfony packages — it looks like tightening for no
reason, but a `composer install` against an 8.3 runtime (an 8.3 Docker base image, an older
CI matrix entry) fails outright otherwise.

## Layout

| Path | What |
|---|---|
| `app/Http/Controllers/AuthController.php` | Hand-written login / register / logout, with rate limiting |
| `app/Http/Controllers/NoteController.php` | CRUD, full-text search, tag sync, Markdown rendering and preview |
| `app/Http/Controllers/NoteImportController.php` | `.md` upload → parse → notes; replace-in-place |
| `app/Http/Controllers/NoteExportController.php` | `.md`, PDF, zip-all, download filenames |
| `app/Http/Controllers/TagController.php` | Tag list, delete, bulk-remove unused |
| `resources/views/layouts/app.blade.php` | Shell: sidebar, theme + collapse scripts |
| `resources/views/partials/sidebar.blade.php` | One nav, rendered twice (desktop rail, mobile drawer) |
| `resources/views/components/icon.blade.php` | Inline SVG icons, `<x-icon name="tags" />` |
| `resources/views/notes/edit.blade.php` | Split-pane editor + debounced autosave |
| `resources/views/notes/pdf.blade.php` | dompdf-only view: plain CSS, no Tailwind, no flex/grid |
| `resources/js/markdown-editor.js` | Toolbar behaviour, keyboard shortcuts, list continuation |
| `resources/js/code-copy.js` | Language labels and copy buttons on code blocks |
| `database/migrations/*_add_fulltext_index_to_notes_table.php` | MySQL `FULLTEXT` index on `notes.title`/`notes.body_md` |
| `docker-compose.yml` | App + MySQL for local/production use; sets the `innodb_ft_*` flags the index needs |

## Things that will bite you

### Rendering

- **`NoteController::render()` is the only place Markdown becomes HTML.** Every path goes
  through it — store, update, preview, import, replace. The editor's preview pane calls
  `POST /notes/preview` rather than rendering in the browser, so preview and stored HTML
  cannot drift. Keep it that way.
- **`html_input => 'escape'`** is what stops a pasted `<script>` becoming real markup, since
  `body_html` is printed with `{!! !!}`. Do not relax it.
- **`==highlight==` is applied after rendering**, and deliberately skips `<pre>` and `<code>`
  regions so a note *about* `==` syntax still shows it literally. Tests cover this.

### Search

- **Search is a MySQL `FULLTEXT` index on `notes.title`/`notes.body_md`**, queried with
  `MATCH ... AGAINST (... IN BOOLEAN MODE)` in `NoteController@index`. InnoDB maintains it
  automatically on insert/update/delete — there is no separate shadow table or triggers to
  keep in sync, unlike the SQLite FTS5 setup this replaced.
- **Boolean-mode operators (`+ - > < ( ) ~ * " @`) are stripped from each search word**
  before the query is built. Without that, a stray `"`, `*` or `(` from the search box is a
  query-syntax error, not a search.
- **The last search term gets a `+word*` prefix clause**, so live search finds something
  while you are still typing the word. Earlier terms are `+word` (required, exact). Remove
  the trailing `*` and typing "prox" reports "Nothing matched" until the word happens to be
  complete.
- **`innodb_ft_min_token_size` must be `1` and `innodb_ft_enable_stopword` must be `0`** on
  the MySQL server, set *before* the `notes_fulltext` index is created (`docker-compose.yml`
  and CI both pass these as server startup flags). The default `min_token_size` of 3 means a
  1-2 character prefix search — exactly what live search sends on the first couple of
  keystrokes — silently matches nothing. Changing either setting after the index already
  exists needs the index rebuilt (`OPTIMIZE TABLE notes` or drop/recreate the migration) to
  take effect on already-indexed rows.
- **InnoDB full-text search only sees committed rows.** A row inserted earlier in an
  open, uncommitted transaction will not turn up in a `MATCH ... AGAINST` run against that
  same transaction. This is why the whole Pest suite uses `DatabaseTruncation`, not
  `RefreshDatabase` — see Testing conventions below.
- **`?partial=1` on the notes index returns just the list fragment** (`notes/_list`), which
  is what live search swaps in. Anything you add *outside* that partial will not update as
  the user types.

### Uploads

- **Validate with `extensions:`, never `mimes:`.** `mimes` sniffs the file's *contents*: a
  `.md` note containing an HTML code block is detected as `text/html` and rejected. Content
  sniffing is meaningless for Markdown, which is plain text quoting any other format. This
  was a real bug; there are regression tests for HTML, XML and JSON inside `.md`.
- Because validation trusts the filename, `parseMarkdownFile()` checks `mb_check_encoding`
  before storing anything.
- **PHP limits apply before Laravel sees the request**: `max_file_uploads` is 20 (hence the
  `max:20` rule) and `post_max_size` is 8 MB — exceed the latter and PHP discards the whole
  POST, which surfaces as "Page Expired", not a validation error.

### Data and authorization

- **Every controller method scopes by `auth()->id()`** and `abort_unless(...)`s on ownership.
  With no policies in the codebase, that scoping is the only thing separating users.
- **`user_id` is not in `Tag`'s `#[Fillable]`**, so `Tag::firstOrCreate()` silently drops it
  and the insert fails on NOT NULL. Assign it directly.
- **`Str::slug()` returns an empty string** for a title with no ASCII letters, which once
  produced downloads named `.md`. `NoteExportController::downloadNames()` always falls back
  to `note` and sends an RFC 5987 UTF-8 name alongside.

### Routing

- **`notes/create` and `notes/preview` are declared before `notes/{note}`**, and
  `tags/unused` before `tags/{tag}`, or the wildcards swallow them and try to resolve
  "create" as a ULID.
- Notes are addressed by **ULID**, via `Note::getRouteKeyName()`.

### Front end

- **The editor's autosave listens to specific fields.** Title and body save on `input`;
  tags and the pin checkbox save on `change`. Tags used to save on `input`, and typing
  "MySql" created the tags `M`, `My`, `MyS`, `MySq`. **Add a new field to the form and you
  must wire it up too** — it will silently never save otherwise.
- **Colours come from CSS custom properties** in `resources/css/app.css` — a `:root` block
  and a `.dark` block. Views use semantic classes (`.card`, `.btn-primary`, `.input`,
  `.side-link`); do not reintroduce hardcoded `slate-*` / `rose-*` utilities.
- **Tailwind only scans source files for class names**, so utility strings built in
  JavaScript get purged. Anything applied from JS (`.code-copy-btn`, `.is-copied`,
  `.is-dragging`) is a real class defined in `app.css`.
- **Anonymous Blade components must live in `resources/views/components/`.** `<x-icon>`
  resolves to `components/icon.blade.php`; putting it in `partials/` throws
  "Unable to locate a class or view for component".
- **Theme and sidebar state are restored by an inline script in `<head>`**, before paint.
  Move it later and the page visibly flashes white or jumps left on every load.
- **Tailwind v4 compiles media queries to range syntax** — `@media (width>=1024px)`, not
  `min-width`. Matters when grepping the built CSS.
- **Find-in-note unwraps its highlights surgically**, never by restoring a snapshot of
  `innerHTML`. The copy buttons and language labels are injected into that same subtree
  after load, and resetting `innerHTML` would silently delete them. It also calls
  `normalize()` afterwards, or the next search cannot match across an old highlight
  boundary. Both are covered by `tests/js/find-in-note.test.mjs`.

## Commands

```sh
php artisan serve --port=8010   # port 8000 is usually occupied on this machine
npm run dev                     # Vite watch;  npm run build for a one-off
php artisan test                # 85 Pest feature tests -- needs a running MySQL, see below
npm run test:js                 # 9 jsdom tests for the find-in-note DOM logic
php artisan migrate:fresh       # rebuilds the schema, notes_fulltext index included
./vendor/bin/pint               # format
docker compose up --build       # app + MySQL, see README's Docker section
```

## Testing conventions

Feature tests only, one file per area (`AuthTest`, `NoteTest`, `ImportTest`, `ExportTest`,
`SearchTest`, `TagTest`, `ReplaceTest`). They drive real HTTP routes rather than calling
controllers directly, which is what makes them catch route ordering and validation bugs.
Every area has a cross-user isolation test; keep that up.

**The whole suite runs against a real MySQL, via `DatabaseTruncation` (`tests/Pest.php`),
not the faster `RefreshDatabase`.** `phpunit.xml` points at `devnotes_testing` on
`127.0.0.1:3306` — start one with `docker compose up db` or point those `DB_*` values at any
MySQL you have running. This is not a style preference: `RefreshDatabase` wraps each test in
a transaction it rolls back, and InnoDB full-text search never sees a row inserted in a
transaction that hasn't committed, so every `SearchTest` assertion would fail. Mixing the two
traits across files doesn't work either — `DatabaseTruncation` commits for real, so its rows
leak into whatever `RefreshDatabase` test happens to run next, since nothing rolls them back.
One strategy for the whole suite is what avoids that.

When fixing a bug, add the regression test in the matching file and say what the old
behaviour was in a comment — several existing tests do this.

Most front-end behaviour is left to manual checking, but `resources/js/find-in-note.js`
manipulates the rendered note's DOM directly, which is easy to get subtly wrong and
awkward to eyeball. Its two pure helpers are exported and tested under `tests/js/` with
jsdom via `npm run test:js`. Follow that pattern only where the logic genuinely warrants
it; this is not an invitation to unit-test the toolbar.
