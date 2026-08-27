{{-- The nav lives here for both the desktop rail and the mobile drawer, so the two can
     never drift apart. $collapsible is true only for the rail: the mobile drawer slides
     over the page and always shows labels. --}}
@php
    $collapsible ??= false;

    $items = [
        ['route' => 'notes.index',   'icon' => 'notes',  'label' => 'Notes',      'active' => request()->routeIs('notes.index', 'notes.show', 'notes.edit')],
        ['route' => 'notes.create',  'icon' => 'new',    'label' => 'New note',   'active' => request()->routeIs('notes.create')],
        ['route' => 'import.create', 'icon' => 'import', 'label' => 'Import',     'active' => request()->routeIs('import.create')],
        ['route' => 'tags.index',    'icon' => 'tags',   'label' => 'Tags',       'active' => request()->routeIs('tags.index')],
        ['route' => 'export.all',    'icon' => 'export', 'label' => 'Export all', 'active' => false],
    ];
@endphp

<div class="side-head">
    <a href="{{ route('notes.index') }}" class="brand text-lg">
        <span class="brand-full">dev<span>notes</span></span>
        <span class="brand-mark">d<span>n</span></span>
    </a>

    @if ($collapsible)
        <button type="button" data-sidebar-toggle class="side-collapse"
                aria-label="Collapse sidebar" aria-expanded="true" title="Collapse sidebar">
            <x-icon name="collapse" class="h-[18px] w-[18px] side-chevron" />
        </button>
    @endif
</div>

<nav class="flex flex-1 flex-col gap-1">
    @foreach ($items as $item)
        <a href="{{ route($item['route']) }}"
           class="side-link {{ $item['active'] ? 'is-active' : '' }}"
           title="{{ $item['label'] }}"
           @if ($item['active']) aria-current="page" @endif>
            <x-icon :name="$item['icon']" />
            <span class="side-label">{{ $item['label'] }}</span>
        </a>
    @endforeach
</nav>

<div class="side-footer">
    <button type="button" data-theme-toggle class="side-link w-full" title="Toggle dark mode">
        <span data-theme-icon-light hidden class="contents"><x-icon name="sun" /></span>
        <span data-theme-icon-dark hidden class="contents"><x-icon name="moon" /></span>
        <span class="side-label" data-theme-label>Theme</span>
    </button>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="side-link w-full" title="Log out">
            <x-icon name="logout" />
            <span class="side-label">Log out</span>
        </button>
    </form>
</div>
