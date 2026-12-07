@php
    $allPages = auth()->user()->pages()->orderBy('id')->get(['id', 'parent_id', 'title', 'icon', 'is_favorite']);
    $tree = $allPages->groupBy(fn ($p) => $p->parent_id ?? 0);
    $favorites = $allPages->where('is_favorite', true);
    $activeId = request()->route('page')?->id;

    $byId = $allPages->keyBy('id');
    $openIds = [];
    $current = $activeId ? $byId->get($activeId) : null;
    while ($current) {
        $openIds[] = $current->id;
        $current = $current->parent_id ? $byId->get($current->parent_id) : null;
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }}</title>
    <style>[x-cloak] { display: none !important; }</style>
    <script>
        try {
            if (localStorage.getItem('theme') === 'dark') {
                document.documentElement.classList.add('dark');
            }
        } catch (e) {}
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased text-gray-800 bg-white">
    <div class="flex h-screen">
        <aside class="sb">
            <a href="{{ route('pages.index') }}" class="sb-brand">
                <span class="sb-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                <span class="min-w-0">
                    <span class="block truncate font-semibold">notionbyfajri</span>
                    <span class="sb-muted block truncate text-xs">{{ auth()->user()->name }}</span>
                </span>
            </a>

            <div class="px-2 space-y-0.5">
                <a href="{{ route('pages.search') }}"
                   class="sb-item {{ request()->routeIs('pages.search') ? 'sb-active' : '' }}">
                    <svg class="sb-icon" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
                    Cari
                </a>
                <a href="{{ route('pages.trash') }}"
                   class="sb-item {{ request()->routeIs('pages.trash') ? 'sb-active' : '' }}">
                    <svg class="sb-icon" viewBox="0 0 24 24"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/></svg>
                    Tempat Sampah
                </a>
                <a href="{{ route('calendar.index') }}"
                class="sb-item {{ request()->routeIs('calendar.*') ? 'sb-active' : '' }}">
                    <svg class="sb-icon" viewBox="0 0 24 24"><rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M9 3v4M15 3v4"/></svg>
                    Kalender
                </a>
                <form method="POST" action="{{ route('pages.store') }}">
                    @csrf
                    <button class="sb-item">
                        <svg class="sb-icon" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
                        Halaman Baru
                    </button>
                </form>
            </div>

            <nav class="flex-1 overflow-y-auto px-2 pb-3">
                @if ($favorites->isNotEmpty())
                    <p class="sb-label">Favorit</p>
                    @foreach ($favorites as $fav)
                        <a href="{{ route('pages.show', $fav->id) }}"
                           class="sb-item {{ $activeId === $fav->id ? 'sb-active' : '' }}">
                            <span>{{ $fav->icon }}</span>
                            <span class="truncate">{{ $fav->title }}</span>
                        </a>
                    @endforeach
                @endif

                <p class="sb-label">Halaman</p>
                <x-page-tree :pages="$tree->get(0, collect())" :tree="$tree"
                             :active-id="$activeId" :open-ids="$openIds" />
            </nav>

            <div class="sb-footer">
                <button type="button" class="sb-item"
                        onclick="const dark = document.documentElement.classList.toggle('dark');
                                 try { localStorage.setItem('theme', dark ? 'dark' : 'light'); } catch (e) {}">
                    <svg class="sb-icon" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8"/><path d="M12 4v16"/></svg>
                    Ganti tema
                </button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="sb-item">
                        <svg class="sb-icon" viewBox="0 0 24 24"><path d="M10 4H5v16h5M15 8l4 4-4 4M19 12H9"/></svg>
                        Keluar
                    </button>
                </form>
            </div>
        </aside>

        <main class="flex-1 overflow-y-auto">
            {{ $slot }}
        </main>
    </div>
</body>
</html>