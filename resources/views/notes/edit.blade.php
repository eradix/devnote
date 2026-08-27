@extends('layouts.app')
@section('title', $note->title . ' — devnotes')

@section('content')
<form method="POST" action="{{ route('notes.update', $note) }}" id="note-form">
    @csrf
    @method('PATCH')

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <input name="title" value="{{ old('title', $note->title) }}" required
               class="title-input min-w-0 flex-1">

        <span id="save-state" class="muted text-xs">Saved</span>

        <label class="muted flex items-center gap-1.5 text-sm">
            <input type="checkbox" name="pinned" value="1" @checked($note->pinned) class="rounded">
            Pin
        </label>

        <button class="btn btn-primary">Save</button>
        <a href="{{ route('notes.show', $note) }}" class="btn-quiet">View</a>
    </div>

    <div class="mb-4">
        <input name="tags" value="{{ old('tags', $note->tags->pluck('name')->implode(', ')) }}"
               placeholder="Tags, comma separated"
               list="all-tags"
               class="input w-full">
        <datalist id="all-tags">
            @foreach ($allTags as $tag)
                <option value="{{ $tag->name }}"></option>
            @endforeach
        </datalist>
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        <div>
            @include('notes._toolbar', ['target' => 'body_md'])
            <textarea id="body_md" name="body_md" spellcheck="false"
                      class="editor-pane h-[65vh]">{{ old('body_md', $note->body_md) }}</textarea>
        </div>

        <div id="preview" class="prose card h-[65vh] max-w-none overflow-y-auto p-6">
            {!! $note->body_html !!}
        </div>
    </div>
</form>

<form method="POST" action="{{ route('notes.replace', $note) }}" enctype="multipart/form-data"
      class="card mt-4 flex flex-wrap items-center gap-3 p-4"
      onsubmit="return confirm('Replace this note\u2019s contents with the uploaded file? The current text will be overwritten.')">
    @csrf

    <div class="min-w-0 flex-1">
        <p class="text-sm font-medium">Replace from file</p>
        <p class="muted text-xs">
            Edited this note as a <code>.md</code> elsewhere? Upload it to overwrite the text here.
            Tags, pin state and the note&rsquo;s link are kept.
        </p>
    </div>

    <label class="muted flex items-center gap-1.5 text-xs">
        <input type="checkbox" name="update_title" value="1" checked class="rounded">
        Update title from the file
    </label>

    <input type="file" name="file" accept=".md,.markdown,.txt" required
           class="input max-w-56 text-xs file:mr-2 file:rounded file:border-0 file:bg-transparent file:text-xs">

    <button class="btn btn-ghost">Replace</button>
</form>

<div class="mt-4 flex items-center gap-4 text-sm">
    <a href="{{ route('export.markdown', $note) }}" class="btn-quiet">Download .md</a>
    <a href="{{ route('export.pdf', $note) }}" class="btn-quiet">Download PDF</a>

    <form method="POST" action="{{ route('notes.destroy', $note) }}" class="ml-auto"
          onsubmit="return confirm('Delete this note permanently?')">
        @csrf
        @method('DELETE')
        <button class="btn-danger">Delete</button>
    </form>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const form = document.getElementById('note-form');
    const body = document.getElementById('body_md');
    const preview = document.getElementById('preview');
    const state = document.getElementById('save-state');
    const token = document.querySelector('meta[name="csrf-token"]').content;

    let timer = null;

    const setState = (text, tone = 'muted') => {
        state.className = 'text-xs ' + tone;
        state.textContent = text;
    };

    // Rendering happens on the server so the preview is byte-identical to what gets
    // stored. Both requests are fired together and the results applied independently.
    const refreshPreview = async () => {
        const response = await fetch(@json(route('notes.preview')), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
            body: JSON.stringify({ body_md: body.value }),
        });

        if (response.ok) {
            preview.innerHTML = (await response.json()).html;
            preview.querySelectorAll('pre code').forEach((block) => hljs.highlightElement(block));
            // The pane just replaced its own DOM, so the copy buttons went with it.
            window.initCodeCopy?.(preview);
        }
    };

    const save = async () => {
        setState('Saving…');

        const data = new FormData(form);
        data.set('_method', 'PATCH');

        const response = await fetch(form.action, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
            body: data,
        });

        if (response.ok) {
            setState('Saved');
        } else {
            setState('Not saved — check the form', 'save-error');
        }
    };

    const schedule = () => {
        setState('Unsaved…');
        clearTimeout(timer);
        timer = setTimeout(() => { refreshPreview(); save(); }, 400);
    };

    form.querySelectorAll('input[name="title"], #body_md').forEach((field) => {
        field.addEventListener('input', schedule);
    });

    // The pin checkbox has no half-typed state to wait for, so it saves immediately.
    form.querySelector('input[name="pinned"]').addEventListener('change', () => {
        clearTimeout(timer);
        save();
    });

    // The tags field deliberately does NOT autosave on every keystroke. It used to, and
    // typing "MySql" created the tags "M", "My", "MyS", "MySq" on the way. It saves on
    // blur instead, by which point you have finished typing the word.
    form.querySelector('input[name="tags"]').addEventListener('change', () => {
        clearTimeout(timer);
        save();
    });

    // Ctrl/Cmd+S saves immediately instead of asking the browser to save the page.
    document.addEventListener('keydown', (event) => {
        if ((event.metaKey || event.ctrlKey) && event.key === 's') {
            event.preventDefault();
            clearTimeout(timer);
            refreshPreview();
            save();
        }
    });
})();
</script>
@endpush
