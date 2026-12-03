<x-notion-layout>
    <div id="page-editor" data-url="{{ route('pages.update', $page) }}"
         class="max-w-3xl mx-auto px-8 py-12">

        <div class="flex justify-end items-center gap-4 text-sm">
            <span id="save-status" class="text-gray-400"></span>
            <form method="POST" action="{{ route('pages.favorite', $page) }}">
                @csrf
                @method('PATCH')
                <button>{{ $page->is_favorite ? '★ Favorit' : '☆ Jadikan favorit' }}</button>
            </form>
        </div>

        <input id="page-icon" value="{{ $page->icon }}" maxlength="16"
               class="w-24 p-0 text-5xl border-0 focus:ring-0">

        <input id="page-title" value="{{ $page->title }}" maxlength="255"
               class="w-full mt-3 p-0 text-4xl font-bold border-0 focus:ring-0">

        <textarea id="page-content" class="hidden">{{ $page->content }}</textarea>
        <div id="editor" class="mt-6"></div>

        <form method="POST" action="{{ route('pages.destroy', $page) }}" class="border-t pt-4"
              onsubmit="return confirm('Pindahkan ke tempat sampah?')">
            @csrf
            @method('DELETE')
            <button class="text-sm text-red-600">Pindahkan ke tempat sampah</button>
        </form>
    </div>
</x-notion-layout>