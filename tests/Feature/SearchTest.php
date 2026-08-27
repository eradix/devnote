<?php

use App\Models\Note;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('full-text search finds a note by a word in its body', function () {
    Note::factory()->for($this->user)->create([
        'title' => 'Queues',
        'body_md' => 'Set retry_after longer than your job timeout.',
    ]);
    Note::factory()->for($this->user)->create([
        'title' => 'Caching',
        'body_md' => 'Tagged cache stores need a taggable driver.',
    ]);

    $this->get('/?q=timeout')->assertOk()->assertSee('Queues')->assertDontSee('Caching');
});

test('search matches on the title too', function () {
    Note::factory()->for($this->user)->create(['title' => 'Nginx Config', 'body_md' => 'Body.']);
    Note::factory()->for($this->user)->create(['title' => 'Apache Config', 'body_md' => 'Body.']);

    $this->get('/?q=nginx')->assertOk()->assertSee('Nginx Config')->assertDontSee('Apache Config');
});

test('the index reflects edits, since the fts triggers keep in sync', function () {
    $note = Note::factory()->for($this->user)->create(['title' => 'Draft', 'body_md' => 'original wording']);

    $this->get('/?q=original')->assertSee('Draft');

    $this->patch(route('notes.update', $note), ['title' => 'Draft', 'body_md' => 'replacement wording']);

    $this->get('/?q=original')->assertDontSee('Draft');
    $this->get('/?q=replacement')->assertSee('Draft');
});

test('a deleted note leaves the search index', function () {
    $note = Note::factory()->for($this->user)->create(['title' => 'Temporary', 'body_md' => 'ephemeral content']);

    $this->get('/?q=ephemeral')->assertSee('Temporary');

    $this->delete(route('notes.destroy', $note));

    $this->get('/?q=ephemeral')->assertDontSee('Temporary');
});

test('punctuation in the search box does not blow up the fts query', function () {
    Note::factory()->for($this->user)->create(['title' => 'Quoted', 'body_md' => 'nothing special here']);

    foreach (['"', '*', 'foo("bar")', 'NEAR(', "it's", 'AND OR NOT'] as $query) {
        $this->get('/?q='.urlencode($query))->assertOk();
    }
});

test('search does not leak another user\'s notes', function () {
    Note::factory()->for(User::factory())->create(['title' => 'Secret', 'body_md' => 'confidential material']);

    $this->get('/?q=confidential')->assertOk()->assertDontSee('Secret');
});

test('notes can be filtered by tag', function () {
    $tagged = Note::factory()->for($this->user)->create(['title' => 'Tagged Note']);
    Note::factory()->for($this->user)->create(['title' => 'Untagged Note']);

    $this->patch(route('notes.update', $tagged), [
        'title' => 'Tagged Note',
        'body_md' => 'body',
        'tags' => 'laravel',
    ]);

    $this->get('/?tag=laravel')->assertOk()->assertSee('Tagged Note')->assertDontSee('Untagged Note');
});
