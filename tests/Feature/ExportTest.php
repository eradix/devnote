<?php

use App\Models\Note;
use App\Models\User;
use Illuminate\Http\UploadedFile;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('a note downloads as markdown with its title as a heading', function () {
    $note = Note::factory()->for($this->user)->create([
        'title' => 'Queue Notes',
        'body_md' => "Use `retry_after`.",
    ]);

    $response = $this->get(route('export.markdown', $note));

    $response->assertOk();

    // Two names are sent: the ASCII fallback, and the readable one browsers prefer.
    expect($response->headers->get('content-disposition'))
        ->toContain('filename=queue-notes.md')
        ->toContain("filename*=utf-8''Queue%20Notes.md");

    expect($response->streamedContent())->toBe("# Queue Notes\n\nUse `retry_after`.\n");
});

test('exporting then re-importing a note round-trips the title and body', function () {
    $note = Note::factory()->for($this->user)->create([
        'title' => 'Round Trip',
        'body_md' => "## Section\n\nSome body text.",
    ]);

    $exported = $this->get(route('export.markdown', $note))->streamedContent();

    $note->delete();

    $this->post('/import', [
        'files' => [UploadedFile::fake()->createWithContent('round-trip.md', $exported)],
    ]);

    $reimported = Note::first();

    expect($reimported->title)->toBe('Round Trip')
        ->and(trim($reimported->body_md))->toBe("## Section\n\nSome body text.");
});

test('a note downloads as a pdf', function () {
    $note = Note::factory()->for($this->user)->create(['title' => 'Pdf Note']);

    $response = $this->get(route('export.pdf', $note));

    $response->assertOk()->assertHeader('content-type', 'application/pdf');

    expect($response->headers->get('content-disposition'))->toContain('filename=pdf-note.pdf');
    expect($response->getContent())->toStartWith('%PDF-');
});

test('all notes download as a zip of markdown files', function () {
    Note::factory()->for($this->user)->create(['title' => 'Alpha', 'body_md' => 'One.']);
    Note::factory()->for($this->user)->create(['title' => 'Beta', 'body_md' => 'Two.']);

    $response = $this->get(route('export.all'));
    $response->assertOk();

    $path = tempnam(sys_get_temp_dir(), 'zip-test');
    file_put_contents($path, $response->streamedContent());

    $zip = new ZipArchive;
    $zip->open($path);

    $names = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $names[] = $zip->getNameIndex($i);
    }

    expect($names)->toEqual(['alpha.md', 'beta.md'])
        ->and($zip->getFromName('alpha.md'))->toBe("# Alpha\n\nOne.\n");

    $zip->close();
    unlink($path);
});

test('notes whose titles slug identically still get separate files in the zip', function () {
    Note::factory()->for($this->user)->create(['title' => 'My Note']);
    Note::factory()->for($this->user)->create(['title' => 'My  note']);

    $response = $this->get(route('export.all'));

    $path = tempnam(sys_get_temp_dir(), 'zip-test');
    file_put_contents($path, $response->streamedContent());

    $zip = new ZipArchive;
    $zip->open($path);

    expect($zip->numFiles)->toBe(2);

    $zip->close();
    unlink($path);
});

test('a user cannot export another user\'s note', function () {
    $other = Note::factory()->for(User::factory())->create();

    $this->get(route('export.markdown', $other))->assertNotFound();
    $this->get(route('export.pdf', $other))->assertNotFound();
});

test('a title with no ascii letters still downloads with a usable filename', function () {
    $note = Note::factory()->for($this->user)->create(['title' => '日本語のノート']);

    $disposition = $this->get(route('export.markdown', $note))
        ->assertOk()
        ->headers->get('content-disposition');

    // Regression: this used to be "attachment; filename=.md" -- a nameless dotfile.
    expect($disposition)->not->toContain('filename=.md')
        ->and($disposition)->toContain("filename*=utf-8''")
        ->and($disposition)->toContain('filename=note.md');
});

test('an emoji-only title downloads with a usable filename', function () {
    $note = Note::factory()->for($this->user)->create(['title' => '🔥🔥🔥']);

    expect($this->get(route('export.markdown', $note))->headers->get('content-disposition'))
        ->not->toContain('filename=.md');
});

test('a pdf of a non-ascii title downloads with a usable filename', function () {
    $note = Note::factory()->for($this->user)->create(['title' => '日本語のノート']);

    $response = $this->get(route('export.pdf', $note))->assertOk();

    expect($response->headers->get('content-disposition'))->not->toContain('filename=.pdf')
        ->and($response->headers->get('content-type'))->toContain('application/pdf')
        ->and($response->getContent())->toStartWith('%PDF-');
});

test('an ascii title keeps its readable filename', function () {
    $note = Note::factory()->for($this->user)->create(['title' => 'Queue Notes']);

    expect($this->get(route('export.markdown', $note))->headers->get('content-disposition'))
        ->toContain('queue-notes.md');
});

test('exporting everything with no notes redirects instead of erroring', function () {
    expect(Note::count())->toBe(0);

    $this->get(route('export.all'))
        ->assertRedirect(route('notes.index'))
        ->assertSessionHas('status', 'There are no notes to export yet.');
});
