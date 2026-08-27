# devnotes

A Markdown note-taking app built for how a web developer actually takes notes: code blocks
treated as real content, full-text search that reaches into them, and — the part most note
apps get wrong — notes that come **in** from `.md` files and go **out** as `.md` or PDF, so
your archive is never trapped inside the app.

Laravel 13 · SQLite · Blade + vanilla JS · Tailwind v4

---

## Features

**Writing**

- Split-pane editor: raw Markdown on the left, rendered preview on the right
- Autosave, debounced — no save button to remember, `Ctrl`/`Cmd`+`S` to force one
- Formatting toolbar with 18 controls, and shortcuts for the ones you use constantly
  (`Ctrl+B` bold, `Ctrl+I` italic, `Ctrl+E` code, `Ctrl+K` link, `Ctrl+1/2/3` headings)
- Lists continue on Enter and renumber themselves; an empty item ends the list
- `==highlight==` renders as a highlight — Markdown has no colour syntax, this is the
  closest equivalent, and it is what Obsidian and Notion use
- Syntax-highlighted code blocks with a language label and a copy button

**Getting notes in and out**

- Import one or many `.md` / `.markdown` / `.txt` files at once, by picker or drag and drop
- The first `# Heading` becomes the note title and is stripped from the body; without one,
  the filename is used
- Re-upload an edited file to **replace** a note in place — it keeps its link, tags and pin
- Export a note as `.md` or PDF, or every note as a zip of Markdown files
- Export → import round-trips losslessly

**Finding things**

- Live search across all notes, updating as you type, with prefix matching
- Find within a long note: press `/`, step through matches with Enter and Shift+Enter
- Tags, with filtering, deletion, and one-click removal of unused tags
- Pin notes to the top of the list

**Interface**

- Light and dark themes, following your system until you pick one
- Collapsible icon sidebar; a slide-over drawer on small screens

---

## Requirements

PHP 8.3+ with `pdo_sqlite`, `mbstring`, `gd`, `zip` and `fileinfo` · Composer 2 · Node 20+

## Setup

```sh
composer install
npm install

cp .env.example .env
php artisan key:generate

touch database/database.sqlite
php artisan migrate

npm run build
php artisan serve
```

Then open http://127.0.0.1:8000 and register an account. There is no seeded user.

For development with hot reloading, run `npm run dev` alongside `php artisan serve` instead
of `npm run build`.

## Commands

```sh
php artisan serve          # the app
npm run dev                # Vite in watch mode  (npm run build for a one-off)
php artisan test           # 85 Pest feature tests
npm run test:js            # 9 jsdom tests
php artisan migrate:fresh  # rebuild the schema, FTS table and triggers included
./vendor/bin/pint          # format
```

## Your data

Everything lives in `database/database.sqlite` — one file. Back it up by copying it. It is
git-ignored on purpose: it is your personal notes and a binary that changes on every save.

If you ever want out, **Export all** gives you a zip of plain Markdown files with no
app-specific syntax in them.

## A note on the code

All logic is written inline in controllers — no Form Request classes, no Action or Service
classes. That is a deliberate choice, not an oversight: this project is a vehicle for
learning the Laravel request flow, so the whole `route → controller → model → view` path
stays visible in one place, and the refactoring into those abstractions is the exercise.
Comments marked `// --- seam:` flag the places where an extraction would naturally go.

See `CLAUDE.md` for the conventions and the sharp edges, and `TODO.md` for what is not
built yet.
