<?php

use App\Models\Note;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Http\UploadedFile;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('uploading a file replaces the note body in place', function () {
    $note = Note::factory()->for($this->user)->create([
        'title' => 'Queue Notes',
        'body_md' => 'the old text',
    ]);

    $file = UploadedFile::fake()->createWithContent('queue-notes.md', "# Queue Notes\n\nthe new text");

    $this->post(route('notes.replace', $note), ['file' => $file])
        ->assertRedirect(route('notes.edit', $note));

    $note->refresh();

    expect($note->body_md)->toBe('the new text')
        ->and($note->body_html)->toContain('the new text')
        ->and(Note::count())->toBe(1);
});

test('replacing keeps the note\'s ulid, tags and pinned state', function () {
    $note = Note::factory()->for($this->user)->create(['title' => 'Keeper', 'pinned' => true]);
    $ulid = $note->ulid;

    $tag = new Tag(['name' => 'laravel', 'slug' => 'laravel']);
    $tag->user_id = $this->user->id;
    $tag->save();
    $note->tags()->attach($tag);

    $this->post(route('notes.replace', $note), [
        'file' => UploadedFile::fake()->createWithContent('keeper.md', 'fresh body'),
    ]);

    $note->refresh();

    expect($note->ulid)->toBe($ulid)
        ->and($note->pinned)->toBeTrue()
        ->and($note->tags->pluck('name')->all())->toEqual(['laravel']);
});

test('the title is updated from the file when asked', function () {
    $note = Note::factory()->for($this->user)->create(['title' => 'Old Title']);

    $this->post(route('notes.replace', $note), [
        'file' => UploadedFile::fake()->createWithContent('x.md', "# Brand New Title\n\nbody"),
        'update_title' => '1',
    ]);

    expect($note->refresh()->title)->toBe('Brand New Title');
});

test('the title is left alone when not asked', function () {
    $note = Note::factory()->for($this->user)->create(['title' => 'Old Title']);

    $this->post(route('notes.replace', $note), [
        'file' => UploadedFile::fake()->createWithContent('x.md', "# Brand New Title\n\nbody"),
    ]);

    expect($note->refresh()->title)->toBe('Old Title');
});

test('replacing rejects a non-markdown file and leaves the note untouched', function () {
    $note = Note::factory()->for($this->user)->create(['body_md' => 'untouched']);

    $this->post(route('notes.replace', $note), [
        'file' => UploadedFile::fake()->create('archive.zip', 10),
    ])->assertSessionHasErrors('file');

    expect($note->refresh()->body_md)->toBe('untouched');
});

test('replacing rejects binary content and leaves the note untouched', function () {
    $note = Note::factory()->for($this->user)->create(['body_md' => 'untouched']);

    $this->post(route('notes.replace', $note), [
        'file' => UploadedFile::fake()->createWithContent('sneaky.md', "\xff\xfe\x00binary"),
    ])->assertSessionHasErrors('file');

    expect($note->refresh()->body_md)->toBe('untouched');
});

test('a user cannot replace another user\'s note', function () {
    $other = Note::factory()->for(User::factory())->create(['body_md' => 'theirs']);

    $this->post(route('notes.replace', $other), [
        'file' => UploadedFile::fake()->createWithContent('x.md', 'hijacked'),
    ])->assertNotFound();

    expect($other->refresh()->body_md)->toBe('theirs');
});

test('a replaced note is findable by its new text and not its old', function () {
    $note = Note::factory()->for($this->user)->create(['title' => 'Searchable', 'body_md' => 'obsolete wording']);

    $this->get('/?q=obsolete')->assertSee('Searchable');

    $this->post(route('notes.replace', $note), [
        'file' => UploadedFile::fake()->createWithContent('x.md', 'refreshed wording'),
    ]);

    $this->get('/?q=obsolete')->assertDontSee('Searchable');
    $this->get('/?q=refreshed')->assertSee('Searchable');
});

test('bulk import updates same-titled notes when the option is on', function () {
    $note = Note::factory()->for($this->user)->create(['title' => 'Shared', 'body_md' => 'version one']);

    $this->post('/import', [
        'files' => [UploadedFile::fake()->createWithContent('shared.md', "# Shared\n\nversion two")],
        'update_existing' => '1',
    ]);

    expect(Note::count())->toBe(1)
        ->and($note->refresh()->body_md)->toBe('version two');
});

test('bulk import still duplicates when the option is off', function () {
    Note::factory()->for($this->user)->create(['title' => 'Shared', 'body_md' => 'version one']);

    $this->post('/import', [
        'files' => [UploadedFile::fake()->createWithContent('shared.md', "# Shared\n\nversion two")],
    ]);

    expect(Note::pluck('title')->all())->toEqual(['Shared', 'Shared (2)']);
});

test('bulk import in update mode reports created and updated separately', function () {
    Note::factory()->for($this->user)->create(['title' => 'Existing', 'body_md' => 'old']);

    $this->post('/import', [
        'files' => [
            UploadedFile::fake()->createWithContent('a.md', "# Existing\n\nnew"),
            UploadedFile::fake()->createWithContent('b.md', "# Brand New\n\nbody"),
        ],
        'update_existing' => '1',
    ])->assertSessionHas('status', '1 note imported, 1 updated.');

    expect(Note::count())->toBe(2);
});

test('update mode only touches the current user\'s notes', function () {
    $mine = Note::factory()->for($this->user)->create(['title' => 'Shared', 'body_md' => 'mine']);
    $theirs = Note::factory()->for(User::factory())->create(['title' => 'Shared', 'body_md' => 'theirs']);

    $this->post('/import', [
        'files' => [UploadedFile::fake()->createWithContent('shared.md', "# Shared\n\nupdated")],
        'update_existing' => '1',
    ]);

    expect($mine->refresh()->body_md)->toBe('updated')
        ->and($theirs->refresh()->body_md)->toBe('theirs');
});
