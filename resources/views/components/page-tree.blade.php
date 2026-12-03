@props(['pages', 'tree', 'activeId', 'openIds'])

@foreach ($pages as $page)
    <div x-data="{ open: {{ in_array($page->id, $openIds) ? 'true' : 'false' }} }">
        <div class="group sb-row {{ $activeId === $page->id ? 'sb-active' : '' }}">
            <button type="button" @click="open = !open" class="sb-small" title="Buka/tutup">
                <svg class="sb-icon transition-transform" :class="open && 'rotate-90'" viewBox="0 0 24 24">
                    <path d="M9 6l6 6-6 6"/>
                </svg>
            </button>

            <a href="{{ route('pages.show', $page->id) }}" class="flex flex-1 min-w-0 items-center gap-2 py-1.5">
                <span>{{ $page->icon }}</span>
                <span class="truncate">{{ $page->title }}</span>
            </a>

            <form method="POST" action="{{ route('pages.store') }}">
                @csrf
                <input type="hidden" name="parent_id" value="{{ $page->id }}">
                <button class="sb-small opacity-0 group-hover:opacity-100" title="Tambah sub-halaman">
                    <svg class="sb-icon" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
                </button>
            </form>
        </div>

        <div x-show="open" x-cloak class="ml-4">
            @if ($tree->has($page->id))
                <x-page-tree :pages="$tree->get($page->id)" :tree="$tree"
                             :active-id="$activeId" :open-ids="$openIds" />
            @else
                <p class="sb-muted px-7 py-1 text-xs">Belum ada sub-halaman</p>
            @endif
        </div>
    </div>
@endforeach