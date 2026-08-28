# devnotes

A Markdown note-taking app built for how a web developer actually takes notes: code blocks
treated as real content, full-text search that reaches into them, and — the part most note
apps get wrong — notes that come **in** from `.md` files and go **out** as `.md` or PDF, so
your archive is never trapped inside the app.

Laravel 13 · MySQL · Blade + vanilla JS · Tailwind v4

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

PHP 8.4+ with `pdo_mysql`, `mbstring`, `gd`, `zip` and `fileinfo` · Composer 2 · Node 20+ ·
MySQL 8+ (a local server, or `docker compose up db`)

## Setup

```sh
composer install
npm install

cp .env.example .env
php artisan key:generate
```

Point the `DB_*` values in `.env` at a running MySQL — the defaults match
`docker compose up db` (database `devnotes`, user/password `devnotes`/`devnotes` on
`127.0.0.1:3306`). Search depends on two server settings that only take effect for indexes
created after they're set, so they need to be in place *before* the first migration:

```sh
mysql -e "SET GLOBAL innodb_ft_min_token_size = 1;"       # needs a restart to actually apply
mysql -e "SET GLOBAL innodb_ft_enable_stopword = 0;"
```

`innodb_ft_min_token_size` isn't dynamically settable — it has to be a server startup flag
(`--innodb-ft-min-token-size=1`) or a line in `my.cnf`, then the server restarted, before
`php artisan migrate` runs. `docker compose up db` already does this for you.

```sh
php artisan migrate

npm run build
php artisan serve
```

Then open http://127.0.0.1:8000 and register an account. There is no seeded user.

For development with hot reloading, run `npm run dev` alongside `php artisan serve` instead
of `npm run build`.

## Running with Docker

```sh
cp .env.example .env
php artisan key:generate --show   # paste the output into APP_KEY in .env

docker compose up --build
```

Then open http://127.0.0.1:8010. `docker-compose.yml` runs a MySQL alongside the app with
the `innodb_ft_*` flags search needs already set, and keeps its data in the `devnotes-db`
named volume, so it survives `docker compose down` (but not `docker compose down -v`). The
app container runs migrations on every start. Config comes from `.env` via `env_file` — the
container never bakes in or regenerates its own `APP_KEY`, so restarts don't invalidate
existing sessions.

## CI

GitHub Actions (`.github/workflows/ci.yml`) runs the Pest suite, the jsdom tests, Pint, and
a Docker build check on every push and pull request against `main`.

## Commands

```sh
php artisan serve          # the app
npm run dev                # Vite in watch mode  (npm run build for a one-off)
php artisan test           # 85 Pest feature tests -- needs a running MySQL, see Requirements
npm run test:js            # 9 jsdom tests
php artisan migrate:fresh  # rebuild the schema, notes_fulltext index included
./vendor/bin/pint          # format
```

## Your data

Everything lives in MySQL — the `devnotes-db` Docker volume if you're running via Compose,
or wherever your own server points. Back it up with `mysqldump`:

```sh
mysqldump -u devnotes -p devnotes > backup.sql
```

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
