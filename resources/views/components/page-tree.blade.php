@props(['pages', 'tree', 'activeId', 'openIds'])

@foreach ($pages as $page)
    <div x-data="{ open: {{ in_array($page->id, $openIds) ? 'true' : 'false' }} }">
        <div class="group flex items-center gap-1 rounded px-1 text-sm hover:bg-gray-200 {{ $activeId === $page->id ? 'bg-gray-200 font-medium' : '' }}">
            <button type="button" @click="open = !open" class="w-5 text-gray-400"
                    x-text="open ? '▾' : '▸'">▸</button>

            <a href="{{ route('pages.show', $page->id) }}" class="flex-1 truncate py-1">
                {{ $page->icon }} {{ $page->title }}
            </a>

            <form method="POST" action="{{ route('pages.store') }}">
                @csrf
                <input type="hidden" name="parent_id" value="{{ $page->id }}">
                <button title="Tambah sub-halaman"
                        class="px-1 text-gray-500 opacity-0 group-hover:opacity-100">+</button>
            </form>
        </div>

        <div x-show="open" x-cloak class="ml-4">
            @if ($tree->has($page->id))
                <x-page-tree :pages="$tree->get($page->id)" :tree="$tree"
                             :active-id="$activeId" :open-ids="$openIds" />
            @else
                <p class="px-2 py-1 text-xs text-gray-400">Belum ada sub-halaman</p>
            @endif
        </div>
    </div>
@endforeach