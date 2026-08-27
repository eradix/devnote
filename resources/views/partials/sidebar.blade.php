{{-- The nav lives here for both the desktop rail and the mobile drawer, so the two can
     never drift apart. --}}
@php
    $items = [
        ['route' => 'notes.index',   'icon' => 'notes',  'label' => 'Notes',      'active' => request()->routeIs('notes.index', 'notes.show', 'notes.edit')],
        ['route' => 'notes.create',  'icon' => 'new',    'label' => 'New note',   'active' => request()->routeIs('notes.create')],
        ['route' => 'import.create', 'icon' => 'import', 'label' => 'Import',     'active' => request()->routeIs('import.create')],
        ['route' => 'tags.index',    'icon' => 'tags',   'label' => 'Tags',       'active' => request()->routeIs('tags.index')],
        ['route' => 'export.all',    'icon' => 'export', 'label' => 'Export all', 'active' => false],
    ];
@endphp

<a href="{{ route('notes.index') }}" class="brand mb-6 flex items-center gap-2 px-3 text-lg">
    dev<span>notes</span>
</a>

<nav class="flex flex-1 flex-col gap-1">
    @foreach ($items as $item)
        <a href="{{ route($item['route']) }}"
           class="side-link {{ $item['active'] ? 'is-active' : '' }}"
           @if ($item['active']) aria-current="page" @endif>
            <x-icon :name="$item['icon']" />
            <span>{{ $item['label'] }}</span>
        </a>
    @endforeach
</nav>

<div class="side-footer">
    <button type="button" data-theme-toggle class="side-link w-full" title="Toggle dark mode">
        <span data-theme-icon-light hidden class="contents"><x-icon name="sun" /></span>
        <span data-theme-icon-dark hidden class="contents"><x-icon name="moon" /></span>
        <span data-theme-label>Theme</span>
    </button>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="side-link w-full">
            <x-icon name="logout" />
            <span>Log out</span>
        </button>
    </form>
</div>
