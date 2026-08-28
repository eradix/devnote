<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Full-text search for notes.
     *
     * A MySQL FULLTEXT index on the columns themselves, kept in sync by InnoDB on
     * every insert/update/delete -- unlike SQLite's FTS5, there is no separate
     * shadow table and no triggers to maintain it.
     */
    public function up(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->fullText(['title', 'body_md'], 'notes_fulltext');
        });
    }

    public function down(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            $table->dropFullText('notes_fulltext');
        });
    }
};
