<?php

namespace App\Models;

use Database\Factories\NoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

#[Fillable(['title', 'slug', 'body_md', 'body_html', 'pinned', 'archived_at'])]
class Note extends Model
{
    /** @use HasFactory<NoteFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'pinned' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Note $note) {
            $note->ulid ??= (string) Str::ulid();
            $note->slug = Str::slug($note->title) ?: 'note';
        });

        static::updating(function (Note $note) {
            if ($note->isDirty('title')) {
                $note->slug = Str::slug($note->title) ?: 'note';
            }
        });
    }

    /**
     * Notes are addressed by ULID in URLs rather than by the auto-increment id,
     * so the id is never guessable from the address bar.
     */
    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }
}
