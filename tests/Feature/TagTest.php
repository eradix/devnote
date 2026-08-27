<?php

use App\Models\Note;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

/** Attaches tags the way the editor does, through the note update endpoint. */
function tagNote(Note $note, string $tags): void
{
    test()->patch(route('notes.update', $note), [
        'title' => $note->title,
        'body_md' => $note->body_md,
        'tags' => $tags,
    ]);
}

test('a tag can be deleted', function () {
    $note = Note::factory()->for($this->user)->create();
    tagNote($note, 'laravel');

    $tag = Tag::first();

    $this->delete(route('tags.destroy', $tag))->assertRedirect(route('tags.index'));

    expect(Tag::count())->toBe(0);
});

test('deleting a tag keeps the note but drops the pivot row', function () {
    $note = Note::factory()->for($this->user)->create();
    tagNote($note, 'laravel');

    expect(DB::table('note_tag')->count())->toBe(1);

    $this->delete(route('tags.destroy', Tag::first()));

    expect(Note::count())->toBe(1)
        ->and(Note::first()->tags)->toBeEmpty()
        ->and(DB::table('note_tag')->count())->toBe(0);
});

test('a user cannot delete another user\'s tag', function () {
    $otherNote = Note::factory()->for(User::factory())->create();

    // user_id is not in Tag's #[Fillable], so it must be assigned rather than passed in.
    $tag = new Tag(['name' => 'theirs', 'slug' => 'theirs']);
    $tag->user_id = $otherNote->user_id;
    $tag->save();

    $this->delete(route('tags.destroy', $tag))->assertNotFound();

    expect(Tag::whereKey($tag->id)->exists())->toBeTrue();
});

test('unused tags can be cleared in one go', function () {
    $note = Note::factory()->for($this->user)->create();
    tagNote($note, 'keep, drop-me, also-drop');

    // Removing two of them from the note leaves the tags themselves behind.
    tagNote($note, 'keep');

    expect(Tag::count())->toBe(3);

    $this->delete(route('tags.unused'))->assertRedirect(route('tags.index'));

    expect(Tag::pluck('name')->all())->toEqual(['keep']);
});

test('clearing unused tags leaves other users\' tags alone', function () {
    $theirNote = Note::factory()->for(User::factory())->create();
    $theirTag = new Tag(['name' => 'theirs', 'slug' => 'theirs']);
    $theirTag->user_id = $theirNote->user_id;
    $theirTag->save();

    $this->delete(route('tags.unused'));

    expect(Tag::whereKey($theirTag->id)->exists())->toBeTrue();
});

test('the tags page shows unused tags and a way to remove them', function () {
    $note = Note::factory()->for($this->user)->create();
    tagNote($note, 'used, spare');
    tagNote($note, 'used');

    $this->get(route('tags.index'))
        ->assertOk()
        ->assertSee('unused')
        ->assertSee('Remove 1 unused');
});

test('re-tagging a note does not duplicate an existing tag', function () {
    $note = Note::factory()->for($this->user)->create();

    tagNote($note, 'laravel');
    tagNote($note, 'laravel, queues');
    tagNote($note, 'laravel');

    expect(Tag::where('slug', 'laravel')->count())->toBe(1);
});

test('two users can each own a tag with the same name', function () {
    $mine = Note::factory()->for($this->user)->create();
    tagNote($mine, 'laravel');

    $otherUser = User::factory()->create();
    $theirs = Note::factory()->for($otherUser)->create();
    $this->actingAs($otherUser);
    tagNote($theirs, 'laravel');

    expect(Tag::where('slug', 'laravel')->count())->toBe(2);
});
