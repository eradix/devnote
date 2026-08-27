@extends('layouts.app')
@section('title', 'Notes — devnotes')

@section('content')
<div class="mb-6 flex flex-wrap items-center gap-3">
    <h1 class="text-2xl font-semibold tracking-tight">Notes</h1>

    {{-- Works as a plain GET form with JavaScript off; live-search.js upgrades it. --}}
    <form method="GET" action="{{ route('notes.index') }}" class="ml-auto flex items-center gap-2"
          data-live-search role="search">
        @if ($tagSlug !== '')
            <input type="hidden" name="tag" value="{{ $tagSlug }}">
        @endif

        <div class="relative">
            <input name="q" value="{{ $search }}" placeholder="Search notes…" class="input w-64"
                   autocomplete="off" aria-label="Search notes">
            <span data-search-spinner hidden class="search-spinner" aria-hidden="true"></span>
        </div>

        <button class="btn btn-ghost" data-search-submit>Search</button>
        <a href="{{ route('notes.index') }}" class="btn-quiet {{ $search === '' && $tagSlug === '' ? 'hidden' : '' }}"
           data-search-clear>Clear</a>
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

<div id="note-list" aria-live="polite" aria-busy="false">
    @include('notes._list', ['notes' => $notes, 'search' => $search])
</div>
@endsection
