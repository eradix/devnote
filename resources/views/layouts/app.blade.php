<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'devnotes')</title>

    {{-- Runs before the stylesheet paints, so a dark-mode user never sees a white flash.
         No stored choice means "follow the system", which is why it checks both. --}}
    <script>
        (() => {
            const stored = localStorage.getItem('theme');
            const dark = stored ? stored === 'dark'
                : window.matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.classList.toggle('dark', dark);
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/github-dark.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js"></script>
</head>
<body class="h-full antialiased">

@auth
    <header class="surface-bar border-b">
        <div class="mx-auto flex max-w-6xl items-center gap-6 px-4 py-3">
            <a href="{{ route('notes.index') }}" class="brand">dev<span>notes</span></a>

            <nav class="flex items-center gap-4 text-sm">
                <a href="{{ route('notes.create') }}" class="nav-link">New</a>
                <a href="{{ route('import.create') }}" class="nav-link">Import</a>
                <a href="{{ route('tags.index') }}" class="nav-link">Tags</a>
                <a href="{{ route('export.all') }}" class="nav-link">Export all</a>
            </nav>

            <div class="ml-auto flex items-center gap-4">
                <button type="button" data-theme-toggle class="md-btn" title="Toggle dark mode">
                    <span data-theme-icon-light hidden>☀</span>
                    <span data-theme-icon-dark hidden>☾</span>
                </button>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn-quiet">Log out</button>
                </form>
            </div>
        </div>
    </header>
@endauth

<main class="mx-auto max-w-6xl px-4 py-8">
    @if (session('status'))
        <div class="alert-ok mb-6">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert-error mb-6">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</main>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        hljs.highlightAll();

        const toggle = document.querySelector('[data-theme-toggle]');
        if (!toggle) return;

        const light = toggle.querySelector('[data-theme-icon-light]');
        const dark = toggle.querySelector('[data-theme-icon-dark]');

        // Show the icon for the theme you would switch *to*, which is the convention
        // people already read without thinking about it.
        const paint = () => {
            const isDark = document.documentElement.classList.contains('dark');
            light.hidden = !isDark;
            dark.hidden = isDark;
        };

        toggle.addEventListener('click', () => {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
            paint();
        });

        // Keep following the system while the user has not made an explicit choice.
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (event) => {
            if (localStorage.getItem('theme')) return;
            document.documentElement.classList.toggle('dark', event.matches);
            paint();
        });

        paint();
    });
</script>
@stack('scripts')
</body>
</html>
