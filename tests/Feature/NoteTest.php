<?php

use App\Models\Note;
use App\Models\User;
use Illuminate\Http\UploadedFile;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('a note can be created and its markdown is rendered', function () {
    $this->post('/notes', [
        'title' => 'Queue Notes',
        'body_md' => "## Retries\n\nUse `retry_after`.",
    ])->assertRedirect();

    $note = Note::first();

    expect($note->title)->toBe('Queue Notes')
        ->and($note->slug)->toBe('queue-notes')
        ->and($note->ulid)->not->toBeEmpty()
        ->and($note->body_html)->toContain('<h2>Retries</h2>')
        ->and($note->body_html)->toContain('<code>retry_after</code>');
});

test('raw html in a note body is escaped rather than rendered', function () {
    $this->post('/notes', [
        'title' => 'Xss',
        'body_md' => '<script>alert(1)</script>',
    ]);

    expect(Note::first()->body_html)->not->toContain('<script>');
});

test('updating a note re-renders the html and syncs tags', function () {
    $note = Note::factory()->for($this->user)->create();

    $this->patch(route('notes.update', $note), [
        'title' => 'Updated Title',
        'body_md' => '# Heading',
        'tags' => 'laravel, queues',
    ])->assertRedirect();

    $note->refresh();

    expect($note->title)->toBe('Updated Title')
        ->and($note->slug)->toBe('updated-title')
        ->and($note->body_html)->toContain('<h1>Heading</h1>')
        ->and($note->tags->pluck('name')->all())->toEqual(['laravel', 'queues']);
});

test('the preview endpoint renders markdown without saving anything', function () {
    $this->postJson(route('notes.preview'), ['body_md' => '**bold**'])
        ->assertOk()
        ->assertJson(fn ($json) => $json->where('html', "<p><strong>bold</strong></p>\n"));

    expect(Note::count())->toBe(0);
});

test('a note can be deleted', function () {
    $note = Note::factory()->for($this->user)->create();

    $this->delete(route('notes.destroy', $note))->assertRedirect(route('notes.index'));

    expect(Note::count())->toBe(0);
});

test('a user cannot see or edit another user\'s note', function () {
    $other = Note::factory()->for(User::factory())->create();

    $this->get(route('notes.show', $other))->assertNotFound();
    $this->get(route('notes.edit', $other))->assertNotFound();
    $this->patch(route('notes.update', $other), ['title' => 'Hijacked'])->assertNotFound();
    $this->delete(route('notes.destroy', $other))->assertNotFound();
});

test('the notes list only shows the current user\'s notes', function () {
    Note::factory()->for($this->user)->create(['title' => 'Mine']);
    Note::factory()->for(User::factory())->create(['title' => 'Theirs']);

    $this->get('/')->assertOk()->assertSee('Mine')->assertDontSee('Theirs');
});

test('double equals renders as a highlight', function () {
    $this->post('/notes', [
        'title' => 'Highlighted',
        'body_md' => 'Remember the ==retry_after== setting.',
    ]);

    expect(Note::first()->body_html)->toContain('<mark>retry_after</mark>');
});

test('highlight syntax inside a code block is left alone', function () {
    $this->post('/notes', [
        'title' => 'Code',
        'body_md' => "Text ==here== is marked.\n\n```\nnot ==marked== in code\n```",
    ]);

    $html = Note::first()->body_html;

    expect($html)->toContain('<mark>here</mark>')
        ->and($html)->toContain('not ==marked== in code')
        ->and($html)->not->toContain('<mark>marked</mark>');
});

test('highlight syntax inside inline code is left alone', function () {
    $this->post('/notes', [
        'title' => 'Inline',
        'body_md' => 'Write `==like this==` to highlight.',
    ]);

    $html = Note::first()->body_html;

    expect($html)->toContain('==like this==')
        ->and($html)->not->toContain('<mark>');
});

test('a lone pair of equals signs is not treated as a highlight', function () {
    $this->post('/notes', [
        'title' => 'Equals',
        'body_md' => 'The check is a == b in loose comparison.',
    ]);

    expect(Note::first()->body_html)->not->toContain('<mark>');
});

test('the preview endpoint highlights too', function () {
    $this->postJson(route('notes.preview'), ['body_md' => '==live=='])
        ->assertOk()
        ->assertJsonFragment(['html' => "<p><mark>live</mark></p>\n"]);
});

test('imported notes get highlights rendered', function () {
    $this->post('/import', ['files' => [
        UploadedFile::fake()->createWithContent('h.md', "# Imported\n\nA ==marked== word.\n"),
    ]]);

    expect(Note::first()->body_html)->toContain('<mark>marked</mark>');
});
