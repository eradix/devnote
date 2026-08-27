@extends('layouts.app')
@section('title', 'Tags — devnotes')

@section('content')
<div class="mb-6 flex flex-wrap items-center gap-3">
    <h1 class="text-2xl font-semibold tracking-tight">Tags</h1>

    @if ($tags->where('notes_count', 0)->isNotEmpty())
        <form method="POST" action="{{ route('tags.unused') }}" class="ml-auto"
              onsubmit="return confirm('Remove every tag that is not on a note?')">
            @csrf
            @method('DELETE')
            <button class="btn btn-ghost">
                Remove {{ $tags->where('notes_count', 0)->count() }} unused
            </button>
        </form>
    @endif
</div>

@forelse ($tags as $tag)
    <div class="card card-hover mb-2 flex items-center gap-3 px-4 py-3">
        <a href="{{ route('notes.index', ['tag' => $tag->slug]) }}" class="min-w-0 flex-1 font-medium hover:underline">
            {{ $tag->name }}
        </a>

        <span class="text-sm" style="color: {{ $tag->notes_count === 0 ? 'var(--warn)' : 'var(--text-muted)' }}">
            {{ $tag->notes_count === 0 ? 'unused' : $tag->notes_count.' '.Str::plural('note', $tag->notes_count) }}
        </span>

        <form method="POST" action="{{ route('tags.destroy', $tag) }}"
              onsubmit="return confirm(@js('Delete the tag “'.$tag->name.'”? Your notes are kept — only the tag is removed.'))">
            @csrf
            @method('DELETE')
            <button class="btn-danger" title="Delete this tag">✕</button>
        </form>
    </div>
@empty
    <div class="dashed-panel muted p-12 text-center">
        No tags yet. Add some in the note editor.
    </div>
@endforelse
@endsection
