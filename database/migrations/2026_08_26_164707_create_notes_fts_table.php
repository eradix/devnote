<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Full-text search for notes.
     *
     * This is an FTS5 "external content" table: it stores no copy of the note text
     * itself, it only indexes what already lives in `notes`. That keeps the database
     * small, but it means SQLite will not keep the index in sync on its own -- the
     * three triggers below are what do that.
     */
    public function up(): void
    {
        DB::statement("
            CREATE VIRTUAL TABLE notes_fts USING fts5(
                title,
                body_md,
                content='notes',
                content_rowid='id',
                tokenize='porter unicode61'
            )
        ");

        DB::statement("
            CREATE TRIGGER notes_ai AFTER INSERT ON notes BEGIN
                INSERT INTO notes_fts(rowid, title, body_md)
                VALUES (new.id, new.title, new.body_md);
            END
        ");

        // The 'delete' command row is not optional. An external content table cannot
        // read the old values back out of `notes` (they are already gone), so it has
        // to be handed them here. Skip this and the index silently rots.
        DB::statement("
            CREATE TRIGGER notes_ad AFTER DELETE ON notes BEGIN
                INSERT INTO notes_fts(notes_fts, rowid, title, body_md)
                VALUES ('delete', old.id, old.title, old.body_md);
            END
        ");

        DB::statement("
            CREATE TRIGGER notes_au AFTER UPDATE ON notes BEGIN
                INSERT INTO notes_fts(notes_fts, rowid, title, body_md)
                VALUES ('delete', old.id, old.title, old.body_md);
                INSERT INTO notes_fts(rowid, title, body_md)
                VALUES (new.id, new.title, new.body_md);
            END
        ");
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS notes_au');
        DB::statement('DROP TRIGGER IF EXISTS notes_ad');
        DB::statement('DROP TRIGGER IF EXISTS notes_ai');
        DB::statement('DROP TABLE IF EXISTS notes_fts');
    }
};
