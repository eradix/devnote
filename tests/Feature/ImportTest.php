<?php

use App\Models\Note;
use App\Models\User;
use Illuminate\Http\UploadedFile;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

test('a markdown file with a heading takes its title from that heading', function () {
    $file = UploadedFile::fake()->createWithContent(
        'queue-notes.md',
        "# Laravel Queue Notes\n\nUse `retry_after` longer than your job.\n"
    );

    $this->post('/import', ['files' => [$file]])->assertRedirect(route('notes.index'));

    $note = Note::first();

    expect($note->title)->toBe('Laravel Queue Notes')
        ->and($note->body_md)->not->toContain('# Laravel Queue Notes')
        ->and($note->body_md)->toContain('retry_after')
        ->and($note->body_html)->toContain('<code>retry_after</code>');
});

test('a markdown file without a heading falls back to the filename', function () {
    $file = UploadedFile::fake()->createWithContent('scratch-thoughts.md', "Just some text.\n");

    $this->post('/import', ['files' => [$file]]);

    expect(Note::first()->title)->toBe('scratch-thoughts');
});

test('only the first heading is treated as the title', function () {
    $file = UploadedFile::fake()->createWithContent(
        'doc.md',
        "# First\n\nBody text.\n\n# Second\n\nMore.\n"
    );

    $this->post('/import', ['files' => [$file]]);

    $note = Note::first();

    expect($note->title)->toBe('First')
        ->and($note->body_md)->toContain('# Second');
});

test('a heading below other content is left alone', function () {
    $file = UploadedFile::fake()->createWithContent('doc.md', "Intro line.\n\n# Not The Title\n");

    $this->post('/import', ['files' => [$file]]);

    $note = Note::first();

    expect($note->title)->toBe('doc')
        ->and($note->body_md)->toContain('# Not The Title');
});

test('windows line endings and a utf-8 bom do not break title extraction', function () {
    $file = UploadedFile::fake()->createWithContent(
        'crlf.md',
        "\xEF\xBB\xBF# CRLF Note\r\n\r\nBody here.\r\n"
    );

    $this->post('/import', ['files' => [$file]]);

    $note = Note::first();

    expect($note->title)->toBe('CRLF Note')
        ->and($note->body_md)->not->toContain("\r");
});

test('several files can be imported at once', function () {
    $this->post('/import', ['files' => [
        UploadedFile::fake()->createWithContent('a.md', "# Alpha\n\nOne.\n"),
        UploadedFile::fake()->createWithContent('b.md', "# Beta\n\nTwo.\n"),
        UploadedFile::fake()->createWithContent('c.txt', "# Gamma\n\nThree.\n"),
    ]])->assertRedirect();

    expect(Note::pluck('title')->sort()->values()->all())->toEqual(['Alpha', 'Beta', 'Gamma']);
});

test('duplicate titles are suffixed rather than colliding', function () {
    $this->post('/import', ['files' => [
        UploadedFile::fake()->createWithContent('a.md', "# Notes\n\nOne.\n"),
        UploadedFile::fake()->createWithContent('b.md', "# Notes\n\nTwo.\n"),
        UploadedFile::fake()->createWithContent('c.md', "# Notes\n\nThree.\n"),
    ]]);

    expect(Note::pluck('title')->all())->toEqual(['Notes', 'Notes (2)', 'Notes (3)']);
});

test('an unsupported file type is rejected', function () {
    $this->post('/import', ['files' => [UploadedFile::fake()->create('archive.zip', 10)]])
        ->assertSessionHasErrors('files.0');

    expect(Note::count())->toBe(0);
});

test('a markdown file containing an html code block imports', function () {
    // Regression: validating with 'mimes' sniffed the file contents, saw text/html and
    // rejected the file. A .md note may quote any other format and is still Markdown.
    $file = UploadedFile::fake()->createWithContent('html-notes.md', <<<'MD'
        # HTML Notes

        ```html
        <!DOCTYPE html>
        <html><body><div class="x">hi</div></body></html>
        ```
        MD);

    $this->post('/import', ['files' => [$file]])->assertSessionHasNoErrors();

    expect(Note::first()->title)->toBe('HTML Notes')
        ->and(Note::first()->body_html)->toContain('language-html');
});

test('a markdown file containing xml or json imports', function () {
    $xml = UploadedFile::fake()->createWithContent('config.md', <<<'MD'
        # Config

        ```xml
        <?xml version="1.0"?><root><a/></root>
        ```
        MD);

    $json = UploadedFile::fake()->createWithContent('api.md', <<<'MD'
        # Api

        ```json
        {"a": 1}
        ```
        MD);

    $this->post('/import', ['files' => [$xml, $json]])->assertSessionHasNoErrors();

    expect(Note::count())->toBe(2);
});

test('a file that is not valid utf-8 text is skipped, not stored', function () {
    $binary = UploadedFile::fake()->createWithContent(
        'sneaky.md',
        "\xff\xfe\x00binary\x00payload"
    );

    $this->post('/import', ['files' => [$binary]])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', fn ($status) => str_contains($status, 'sneaky.md'));

    expect(Note::count())->toBe(0);
});

test('more than twenty files at once is rejected with a clear message', function () {
    $files = collect(range(1, 21))
        ->map(fn ($i) => UploadedFile::fake()->createWithContent("note-{$i}.md", "# Note {$i}"))
        ->all();

    $this->post('/import', ['files' => $files])
        ->assertSessionHasErrors(['files' => 'You can import up to 20 files at a time.']);

    expect(Note::count())->toBe(0);
});

test('the extension error message is readable rather than mentioning files.0', function () {
    $this->post('/import', ['files' => [UploadedFile::fake()->create('archive.zip', 10)]])
        ->assertSessionHasErrors(['files.0' => 'Only .md, .markdown and .txt files can be imported.']);
});

test('imported notes belong to the importing user', function () {
    $this->post('/import', ['files' => [
        UploadedFile::fake()->createWithContent('a.md', "# Mine\n\nBody.\n"),
    ]]);

    expect(Note::first()->user_id)->toBe($this->user->id);
});
