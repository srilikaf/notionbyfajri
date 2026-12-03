<x-notion-layout>
    <div class="max-w-3xl mx-auto px-8 py-12">
        <h1 class="text-3xl font-bold mb-4">🔍 Cari</h1>

        <form method="GET" action="{{ route('pages.search') }}">
            <input name="q" value="{{ $q }}" autofocus placeholder="Ketik lalu tekan Enter"
                   class="w-full rounded-md border-gray-300">
        </form>

        <div class="mt-4 divide-y">
            @forelse ($results as $page)
                <a href="{{ route('pages.show', $page) }}" class="block py-3 hover:bg-gray-50">
                    {{ $page->icon }} {{ $page->title }}
                </a>
            @empty
                <p class="py-3 text-gray-500">{{ $q === '' ? '' : 'Tidak ditemukan.' }}</p>
            @endforelse
        </div>
    </div>
</x-notion-layout>