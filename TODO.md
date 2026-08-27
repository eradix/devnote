# devnotes — open items

Findings from the review pass that we deliberately deferred. Nothing here is urgent;
the app works without any of it.

## Missing features

- **Password reset.** The `password_reset_tokens` table exists (Laravel created it) but
  nothing is wired to it, so a forgotten password means a lost account. `MAIL_MAILER=log`
  means reset links would land in `storage/logs/laravel.log`, which is fine locally.
- **Undo for "Replace from file".** Replacing a note overwrites its body with no history.
  A `note_versions` table written on every replace would make it recoverable.

## Dead code — decide, then either wire up or delete

- **`notes.archived_at`** is filtered on in `NoteController@index`
  (`whereNull('notes.archived_at')`) but nothing ever sets it. Notes can only be hard
  deleted. Either add archiving as a gentler alternative to deletion, or drop the column.
- **`notes.slug`** is written by the `Note::booted()` hook and never read — every export
  recomputes `Str::slug($note->title)` instead. Harmless, but it is a column pretending
  to matter.

## Performance — irrelevant now, matters at scale

- **No index on `notes.title`.** The import de-duplication loop queries
  `where('user_id', ...)->where('title', ...)` once per file, and again per collision.
- **`TagController@destroyUnused` deletes in a loop**, one query per tag, where a single
  `whereIn` would do.
- **`NoteExportController@all` loads every note into memory** before zipping them.

## Known limits, not bugs

- `post_max_size` is 8 MB. Selecting more than that in one import makes PHP discard the
  whole request, which surfaces as "Page Expired" rather than a validation error.
- Concurrent edits are last-write-wins; there is no conflict detection.
