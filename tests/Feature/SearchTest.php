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

test('the partial flag returns only the list fragment', function () {
    Note::factory()->for($this->user)->create(['title' => 'Fragment Note', 'body_md' => 'body']);

    $full = $this->get('/')->assertOk()->getContent();
    $partial = $this->get('/?partial=1')->assertOk()->getContent();

    expect($partial)->toContain('Fragment Note')
        ->and($partial)->not->toContain('<html')
        ->and($partial)->not->toContain('side-link')      // no sidebar
        ->and($partial)->not->toContain('data-live-search'); // no search form

    expect($full)->toContain('<html')->toContain('data-live-search');
});

test('the partial honours the search query', function () {
    Note::factory()->for($this->user)->create(['title' => 'Nginx', 'body_md' => 'proxy_pass config']);
    Note::factory()->for($this->user)->create(['title' => 'Apache', 'body_md' => 'unrelated words']);

    $partial = $this->get('/?q=proxy_pass&partial=1')->assertOk()->getContent();

    expect($partial)->toContain('Nginx')->not->toContain('Apache');
});

test('the partial honours the tag filter alongside a query', function () {
    $tagged = Note::factory()->for($this->user)->create(['title' => 'Tagged', 'body_md' => 'shared word']);
    Note::factory()->for($this->user)->create(['title' => 'Untagged', 'body_md' => 'shared word']);

    $this->patch(route('notes.update', $tagged), [
        'title' => 'Tagged', 'body_md' => 'shared word', 'tags' => 'keep',
    ]);

    $partial = $this->get('/?q=shared&tag=keep&partial=1')->assertOk()->getContent();

    expect($partial)->toContain('Tagged')->not->toContain('Untagged');
});

test('the partial renders the empty state for a query with no matches', function () {
    Note::factory()->for($this->user)->create(['title' => 'Something', 'body_md' => 'body']);

    expect($this->get('/?q=nomatcheshere&partial=1')->assertOk()->getContent())
        ->toContain('Nothing matched');
});

test('the partial does not leak another user\'s notes', function () {
    Note::factory()->for(User::factory())->create(['title' => 'Secret', 'body_md' => 'confidential']);

    expect($this->get('/?q=confidential&partial=1')->assertOk()->getContent())
        ->not->toContain('Secret');
});

test('the partial paginates like the full page', function () {
    Note::factory()->count(25)->for($this->user)->create(['body_md' => 'commonword']);

    $page1 = $this->get('/?q=commonword&partial=1')->getContent();
    $page2 = $this->get('/?q=commonword&page=2&partial=1')->getContent();

    expect(substr_count($page1, '<article'))->toBe(20)
        ->and(substr_count($page2, '<article'))->toBe(5);
});

test('the partial requires authentication', function () {
    auth()->logout();

    $this->get('/?partial=1')->assertRedirect(route('login'));
});

test('a partially typed word matches as a prefix', function () {
    Note::factory()->for($this->user)->create(['title' => 'Nginx', 'body_md' => 'proxy_pass and gzip']);

    // Live search would otherwise say "Nothing matched" on every keystroke until the
    // word happened to be complete.
    foreach (['p', 'pr', 'pro', 'prox', 'proxy'] as $partial) {
        $this->get('/?q='.$partial)->assertOk()->assertSee('Nginx');
    }
});

test('only the last word is treated as a prefix', function () {
    Note::factory()->for($this->user)->create(['title' => 'Both', 'body_md' => 'alpha bravo']);
    Note::factory()->for($this->user)->create(['title' => 'Second Only', 'body_md' => 'alphabet bravo']);

    // "alpha bravo" -> "alpha" exact, "bravo" prefix. Both notes contain bravo, but
    // only the first contains the exact word alpha.
    $this->get('/?q=alpha+bra')->assertOk()->assertSee('Both')->assertDontSee('Second Only');
});

test('prefix matching does not break the punctuation guard', function () {
    Note::factory()->for($this->user)->create(['title' => 'Quoted', 'body_md' => 'nothing special']);

    foreach (['"', '*', '"*', 'foo("bar")', 'NEAR(', "it's", 'AND OR NOT', '^', '-'] as $query) {
        $this->get('/?q='.urlencode($query))->assertOk();
    }
});
