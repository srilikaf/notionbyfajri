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
        <aside class="w-64 shrink-0 flex flex-col bg-gray-50 border-r">
            <a href="{{ route('pages.index') }}" class="px-4 py-3 font-bold">notionbyfajri</a>

            <div class="px-2 text-sm text-gray-600">
                <a href="{{ route('pages.search') }}" class="block px-2 py-1 rounded hover:bg-gray-200">🔍 Cari</a>
                <a href="{{ route('pages.trash') }}" class="block px-2 py-1 rounded hover:bg-gray-200">🗑️ Tempat Sampah</a>
                <form method="POST" action="{{ route('pages.store') }}">
                    @csrf
                    <button class="w-full text-left px-2 py-1 rounded hover:bg-gray-200">+ Halaman Baru</button>
                </form>
            </div>

            <nav class="flex-1 overflow-y-auto p-2">
                @if ($favorites->isNotEmpty())
                    <p class="px-2 text-xs font-semibold text-gray-400">FAVORIT</p>
                    @foreach ($favorites as $fav)
                        <a href="{{ route('pages.show', $fav->id) }}"
                           class="block truncate rounded px-2 py-1 text-sm hover:bg-gray-200">
                            {{ $fav->icon }} {{ $fav->title }}
                        </a>
                    @endforeach
                @endif

                <p class="mt-3 px-2 text-xs font-semibold text-gray-400">HALAMAN</p>
                <x-page-tree :pages="$tree->get(0, collect())" :tree="$tree"
                             :active-id="$activeId" :open-ids="$openIds" />
            </nav>

            <div class="border-t p-3 text-sm">
                <button type="button" class="mb-2 block"
                        onclick="const dark = document.documentElement.classList.toggle('dark');
                                try { localStorage.setItem('theme', dark ? 'dark' : 'light'); } catch (e) {}">
                    🌓 Ganti tema
                </button>
                <p class="truncate">{{ auth()->user()->name }}</p>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="text-gray-500 hover:text-red-600">Keluar</button>
                </form>
            </div>
        </aside>

        <main class="flex-1 overflow-y-auto">
            {{ $slot }}
        </main>
    </div>
</body>
</html>