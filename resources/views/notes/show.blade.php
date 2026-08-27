@extends('layouts.app')
@section('title', $note->title . ' — devnotes')

@section('content')
<div class="mx-auto max-w-3xl">
    <div class="mb-6 flex flex-wrap items-start gap-3">
        <div class="min-w-0 flex-1">
            <h1 class="text-3xl font-semibold tracking-tight">
                @if ($note->pinned)<span style="color: var(--accent)" class="mr-1">★</span>@endif
                {{ $note->title }}
            </h1>
            <p class="muted mt-1 text-sm">Updated {{ $note->updated_at->diffForHumans() }}</p>

            @if ($note->tags->isNotEmpty())
                <div class="mt-3 flex flex-wrap gap-1.5">
                    @foreach ($note->tags as $tag)
                        <a href="{{ route('notes.index', ['tag' => $tag->slug]) }}" class="tag-pill">{{ $tag->name }}</a>
                    @endforeach
                </div>
            @endif
        </div>

        <button type="button" data-find-open class="btn btn-ghost" title="Find in this note  ( / )">
            Find
        </button>
        <a href="{{ route('notes.edit', $note) }}" class="btn btn-ghost">Edit</a>
    </div>

    {{-- Sticky so it stays reachable while you scroll a long note. --}}
    <div data-find-bar hidden class="find-bar">
        <input data-find-input type="search" placeholder="Find in this note…"
               class="input flex-1" autocomplete="off" aria-label="Find in this note">
        <span data-find-count class="muted shrink-0 text-xs tabular-nums" aria-live="polite"></span>
        <button type="button" data-find-prev class="md-btn" title="Previous match (Shift+Enter)">↑</button>
        <button type="button" data-find-next class="md-btn" title="Next match (Enter)">↓</button>
        <button type="button" data-find-close class="md-btn" title="Close (Esc)">✕</button>
    </div>

    <article data-note-body class="prose card max-w-none p-8">
        {!! $note->body_html !!}
    </article>

    <div class="mt-4 flex items-center gap-4 text-sm">
        <a href="{{ route('export.markdown', $note) }}" class="btn-quiet">Download .md</a>
        <a href="{{ route('export.pdf', $note) }}" class="btn-quiet">Download PDF</a>
        <a href="{{ route('notes.index') }}" class="btn-quiet ml-auto">Back to notes</a>
    </div>
</div>
@endsection
