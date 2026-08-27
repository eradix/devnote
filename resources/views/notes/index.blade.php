@extends('layouts.app')
@section('title', 'Notes — devnotes')

@section('content')
<div class="mb-6 flex flex-wrap items-center gap-3">
    <h1 class="text-2xl font-semibold tracking-tight">Notes</h1>

    <form method="GET" action="{{ route('notes.index') }}" class="ml-auto flex items-center gap-2">
        @if ($tagSlug !== '')
            <input type="hidden" name="tag" value="{{ $tagSlug }}">
        @endif
        <input name="q" value="{{ $search }}" placeholder="Search notes…" class="input w-64">
        <button class="btn btn-ghost">Search</button>
        @if ($search !== '' || $tagSlug !== '')
            <a href="{{ route('notes.index') }}" class="btn-quiet">Clear</a>
        @endif
    </form>

    <a href="{{ route('notes.create') }}" class="btn btn-primary">New note</a>
</div>

@if ($tags->isNotEmpty())
    <div class="mb-6 flex flex-wrap gap-2">
        @foreach ($tags as $tag)
            <a href="{{ route('notes.index', ['tag' => $tag->slug, 'q' => $search ?: null]) }}"
               class="chip {{ $tagSlug === $tag->slug ? 'chip-active' : '' }}">{{ $tag->name }}</a>
        @endforeach
    </div>
@endif

@forelse ($notes as $note)
    <article class="card card-hover mb-3 p-4">
        <div class="flex items-start gap-3">
            <div class="min-w-0 flex-1">
                <a href="{{ route('notes.show', $note) }}" class="font-medium hover:underline">
                    @if ($note->pinned)<span style="color: var(--accent)" class="mr-1">★</span>@endif
                    {{ $note->title }}
                </a>
                <p class="muted mt-1 line-clamp-2 text-sm">
                    {{ Str::limit(strip_tags($note->body_html ?? ''), 180) }}
                </p>
                @if ($note->tags->isNotEmpty())
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        @foreach ($note->tags as $tag)
                            <span class="tag-pill">{{ $tag->name }}</span>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="muted flex shrink-0 items-center gap-3 text-xs">
                <span>{{ $note->updated_at->diffForHumans() }}</span>
                <a href="{{ route('notes.edit', $note) }}" class="btn-quiet">Edit</a>
            </div>
        </div>
    </article>
@empty
    <div class="dashed-panel p-12 text-center">
        <p class="muted">
            @if ($search !== '')
                Nothing matched “{{ $search }}”.
            @else
                No notes yet.
            @endif
        </p>
        <p class="muted mt-3 text-sm">
            <a href="{{ route('notes.create') }}" class="btn-quiet font-medium underline">Write one</a>
            or
            <a href="{{ route('import.create') }}" class="btn-quiet font-medium underline">import a .md file</a>.
        </p>
    </div>
@endforelse

<div class="pagination-wrap mt-6">{{ $notes->links() }}</div>
@endsection
