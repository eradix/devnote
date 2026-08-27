{{-- Rendered on its own by NoteController@index when ?partial=1, so live search can
     swap just this fragment instead of reloading the page. Keep it self-contained:
     anything outside this file will not update as you type. --}}
<div data-note-list-inner data-total="{{ $notes->total() }}">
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
</div>
