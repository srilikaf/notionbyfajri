<x-notion-layout>
    <div class="max-w-3xl mx-auto px-8 py-12">
        <h1 class="text-3xl font-bold mb-4">🗑️ Tempat Sampah</h1>

        <div class="divide-y">
            @forelse ($pages as $page)
                <div class="flex items-center gap-4 py-3">
                    <span class="flex-1 truncate">{{ $page->icon }} {{ $page->title }}</span>

                    <form method="POST" action="{{ route('pages.restore', $page->id) }}">
                        @csrf
                        @method('PATCH')
                        <button class="text-sm text-blue-600">Pulihkan</button>
                    </form>

                    <form method="POST" action="{{ route('pages.forceDelete', $page->id) }}"
                          onsubmit="return confirm('Hapus permanen? Tidak bisa dikembalikan.')">
                        @csrf
                        @method('DELETE')
                        <button class="text-sm text-red-600">Hapus permanen</button>
                    </form>
                </div>
            @empty
                <p class="py-3 text-gray-500">Tempat sampah kosong.</p>
            @endforelse
        </div>
    </div>
</x-notion-layout>