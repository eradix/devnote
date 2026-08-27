@extends('layouts.app')
@section('title', 'New note — devnotes')

@section('content')
<div class="mx-auto max-w-2xl">
    <h1 class="mb-6 text-2xl font-semibold tracking-tight">New note</h1>

    <form method="POST" action="{{ route('notes.store') }}" class="card space-y-4 p-6">
        @csrf

        <div>
            <label for="title" class="mb-1 block text-sm font-medium">Title</label>
            <input id="title" name="title" value="{{ old('title') }}" required autofocus class="input w-full">
        </div>

        <div>
            <label for="body_md" class="mb-1 block text-sm font-medium">
                Body <span class="muted">(Markdown)</span>
            </label>
            @include('notes._toolbar', ['target' => 'body_md'])
            <textarea id="body_md" name="body_md" rows="14" class="editor-pane">{{ old('body_md') }}</textarea>
        </div>

        <div class="flex items-center gap-3">
            <button class="btn btn-primary">Create and edit</button>
            <a href="{{ route('notes.index') }}" class="btn-quiet">Cancel</a>
        </div>
    </form>
</div>
@endsection
