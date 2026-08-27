@extends('layouts.app')
@section('title', 'Import — devnotes')

@section('content')
<div class="mx-auto max-w-2xl">
    <h1 class="mb-2 text-2xl font-semibold tracking-tight">Import Markdown</h1>
    <p class="muted mb-6 text-sm">
        Upload <code class="tag-pill">.md</code>, <code class="tag-pill">.markdown</code>
        or <code class="tag-pill">.txt</code> files — up to 50 at a time, 2&nbsp;MB each.
        If a file starts with a <code class="tag-pill"># Heading</code>, that becomes the note title
        and is removed from the body; otherwise the filename is used.
    </p>

    <form method="POST" action="{{ route('import.store') }}" enctype="multipart/form-data"
          class="card space-y-4 p-6">
        @csrf

        <label id="dropzone"
               class="dashed-panel flex cursor-pointer flex-col items-center justify-center px-6 py-12 text-center">
            <span class="text-sm font-medium">Choose files or drag them here</span>
            <span id="file-summary" class="muted mt-1 text-xs">Nothing selected yet</span>
            <input id="files" type="file" name="files[]" multiple accept=".md,.markdown,.txt" class="hidden">
        </label>

        <label class="muted flex items-start gap-2 text-sm">
            <input type="checkbox" name="update_existing" value="1" class="mt-0.5 rounded">
            <span>
                Update notes that already have the same title
                <span class="block text-xs">
                    Re-import files you have edited and they refresh the existing note instead of
                    creating &ldquo;Title (2)&rdquo;.
                </span>
            </span>
        </label>

        <div class="flex items-center gap-3">
            <button class="btn btn-primary">Import</button>
            <a href="{{ route('notes.index') }}" class="btn-quiet">Cancel</a>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const input = document.getElementById('files');
    const zone = document.getElementById('dropzone');
    const summary = document.getElementById('file-summary');

    const describe = () => {
        const count = input.files.length;
        summary.textContent = count === 0
            ? 'Nothing selected yet'
            : count === 1 ? input.files[0].name : count + ' files selected';
    };

    input.addEventListener('change', describe);

    ['dragenter', 'dragover'].forEach((event) => zone.addEventListener(event, (e) => {
        e.preventDefault();
        zone.classList.add('is-dragging');
    }));

    ['dragleave', 'drop'].forEach((event) => zone.addEventListener(event, (e) => {
        e.preventDefault();
        zone.classList.remove('is-dragging');
    }));

    zone.addEventListener('drop', (e) => {
        // Assigning a DataTransfer's FileList is the only way to get dropped files
        // into a plain <input type="file"> so the normal form POST carries them.
        input.files = e.dataTransfer.files;
        describe();
    });
})();
</script>
@endpush
