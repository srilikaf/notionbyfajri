<x-notion-layout>
    @if ($page->cover)
        <img src="{{ asset('storage/'.$page->cover) }}" alt="Cover" class="w-full h-52 object-cover">
    @endif

    <div class="max-w-3xl mx-auto px-8 pt-4 flex items-center gap-4 text-sm text-gray-400">
        <form method="POST" action="{{ route('pages.cover', $page) }}" enctype="multipart/form-data">
            @csrf
            <label class="cursor-pointer hover:text-gray-600">
                🖼️ {{ $page->cover ? 'Ganti cover' : 'Tambah cover' }}
                <input type="file" name="cover" accept="image/*" class="hidden" onchange="this.form.submit()">
            </label>
        </form>

        @if ($page->cover)
            <form method="POST" action="{{ route('pages.cover.destroy', $page) }}">
                @csrf
                @method('DELETE')
                <button class="hover:text-red-600">Hapus cover</button>
            </form>
        @endif

        @error('cover')
            <span class="text-red-600">{{ $message }}</span>
        @enderror
    </div>

    <div id="page-editor" data-url="{{ route('pages.update', $page) }}"
         class="max-w-3xl mx-auto px-8 py-6">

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
                class="w-full mt-3 px-0 py-1 text-4xl font-bold leading-normal border-0 focus:ring-0">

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