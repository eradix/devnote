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

            // Applied here too, so a collapsed rail does not paint wide and then snap
            // narrow -- the content would visibly jump left on every page load.
            document.documentElement.classList.toggle(
                'sidebar-collapsed',
                localStorage.getItem('sidebar') === 'collapsed'
            );
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/github-dark.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js"></script>
</head>
<body class="h-full antialiased">

@auth
    {{-- Desktop rail: always visible from lg up. --}}
    <aside class="sidebar hidden lg:flex">
        @include('partials.sidebar', ['collapsible' => true])
    </aside>

    {{-- Mobile drawer: the same nav, slid in over the page. --}}
    <div data-drawer hidden>
        <div class="drawer-scrim" data-drawer-close></div>
        <aside class="sidebar drawer-panel">
            <button type="button" data-drawer-close
                    class="side-close" aria-label="Close menu">
                <x-icon name="close" />
            </button>
            @include('partials.sidebar')
        </aside>
    </div>

    <div class="app-main">
        {{-- Mobile top bar, with the hamburger. --}}
        <header class="surface-bar flex items-center gap-3 border-b px-4 py-3 lg:hidden">
            <button type="button" data-drawer-open class="md-btn" aria-label="Open menu">
                <x-icon name="menu" />
            </button>
            <a href="{{ route('notes.index') }}" class="brand">dev<span>notes</span></a>
        </header>

        <main class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
@endauth

@guest
    <main class="mx-auto max-w-5xl px-4 py-8">
        @include('partials.flash')
        @yield('content')
    </main>
@endguest

<script>
    document.addEventListener('DOMContentLoaded', () => {
        hljs.highlightAll();

        // --- theme -------------------------------------------------------------
        const toggles = document.querySelectorAll('[data-theme-toggle]');

        // Show the icon for the theme you would switch *to*, which is the convention
        // people already read without thinking about it.
        const paint = () => {
            const isDark = document.documentElement.classList.contains('dark');
            document.querySelectorAll('[data-theme-icon-light]').forEach((el) => el.hidden = !isDark);
            document.querySelectorAll('[data-theme-icon-dark]').forEach((el) => el.hidden = isDark);
            document.querySelectorAll('[data-theme-label]').forEach((el) => {
                el.textContent = isDark ? 'Light mode' : 'Dark mode';
            });
        };

        toggles.forEach((toggle) => toggle.addEventListener('click', () => {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
            paint();
        }));

        // Keep following the system while the user has not made an explicit choice.
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (event) => {
            if (localStorage.getItem('theme')) return;
            document.documentElement.classList.toggle('dark', event.matches);
            paint();
        });

        paint();

        // --- collapsible rail --------------------------------------------------
        document.querySelectorAll('[data-sidebar-toggle]').forEach((button) => {
            button.addEventListener('click', () => {
                const collapsed = document.documentElement.classList.toggle('sidebar-collapsed');
                localStorage.setItem('sidebar', collapsed ? 'collapsed' : 'expanded');
                button.setAttribute('aria-expanded', String(!collapsed));
                button.setAttribute('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
                button.title = collapsed ? 'Expand sidebar' : 'Collapse sidebar';
            });

            // Reflect the state restored by the inline script above.
            const collapsed = document.documentElement.classList.contains('sidebar-collapsed');
            button.setAttribute('aria-expanded', String(!collapsed));
            button.setAttribute('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
            button.title = collapsed ? 'Expand sidebar' : 'Collapse sidebar';
        });

        // --- mobile drawer -----------------------------------------------------
        const drawer = document.querySelector('[data-drawer]');
        if (!drawer) return;

        const open = () => { drawer.hidden = false; document.body.style.overflow = 'hidden'; };
        const close = () => { drawer.hidden = true; document.body.style.overflow = ''; };

        document.querySelector('[data-drawer-open]')?.addEventListener('click', open);
        drawer.querySelectorAll('[data-drawer-close]').forEach((el) => el.addEventListener('click', close));
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });
    });
</script>
@stack('scripts')
</body>
</html>
