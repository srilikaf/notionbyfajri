@php
    $bulanIni = $month->format('Y-m');
    $daftar = $events->sortKeys()->filter(fn ($list, $tgl) => str_starts_with($tgl, $bulanIni));

    $data = fn ($event, $tanggal) => [
        'id' => $event->id,
        'title' => $event->title,
        'date' => $tanggal,
        'start_time' => $event->start_time ? substr($event->start_time, 0, 5) : '',
        'color' => $event->color,
        'notes' => $event->notes ?? '',
    ];
@endphp
<x-notion-layout>
    <style>
        .cal { max-width: 64rem; margin: 0 auto; padding: 2rem 1.5rem; }
        .cal-head { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem; margin-bottom: 1rem; }
        .cal-head h1 { flex: 1; font-size: 1.5rem; font-weight: 700; }
        .cal-btn { padding: .3rem .8rem; border: 1px solid rgba(128,128,128,.4); border-radius: .5rem; font-size: .85rem; }
        .cal-btn:hover { background: rgba(128,128,128,.15); }
        .cal-btn.aktif { border-color: #d99a1e; background: rgba(217,154,30,.15); }
        .cal-switch { display: flex; gap: .25rem; }
        .cal-grid { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); border-top: 1px solid rgba(128,128,128,.3); border-left: 1px solid rgba(128,128,128,.3); }
        .cal-dow { padding: .4rem; font-size: .75rem; text-align: center; opacity: .6; border-right: 1px solid rgba(128,128,128,.3); border-bottom: 1px solid rgba(128,128,128,.3); }
        .cal-day { min-height: 6.5rem; padding: .3rem; cursor: pointer; border-right: 1px solid rgba(128,128,128,.3); border-bottom: 1px solid rgba(128,128,128,.3); }
        .cal-day:hover { background: rgba(128,128,128,.08); }
        .cal-day.luar { opacity: .4; }
        .cal-num { display: inline-grid; place-items: center; min-width: 1.5rem; height: 1.5rem; font-size: .8rem; border-radius: 999px; }
        .cal-day.hari-ini .cal-num { background: #d99a1e; color: #fff; font-weight: 700; }
        .cal-ev { display: block; width: 100%; margin-top: .2rem; padding: .1rem .35rem; overflow: hidden; font-size: .75rem; text-align: left; text-overflow: ellipsis; white-space: nowrap; border-radius: .3rem; border-left: 3px solid; }
        .c-blue { background: rgba(66,135,220,.22); border-color: #4287dc; }
        .c-red { background: rgba(224,82,82,.22); border-color: #e05252; }
        .c-green { background: rgba(68,170,110,.22); border-color: #44aa6e; }
        .c-yellow { background: rgba(217,154,30,.25); border-color: #d99a1e; }
        .c-purple { background: rgba(150,100,210,.25); border-color: #9664d2; }
        .c-gray { background: rgba(140,140,140,.25); border-color: #8c8c8c; }

        .cal-list-day { margin-top: 1.5rem; }
        .cal-list-day h2 { padding-bottom: .4rem; font-size: .9rem; font-weight: 600; border-bottom: 1px solid rgba(128,128,128,.3); }
        .cal-list-day.hari-ini h2 { color: #d99a1e; }
        .cal-item { display: flex; align-items: flex-start; gap: .75rem; width: 100%; padding: .6rem .5rem; text-align: left; border-bottom: 1px solid rgba(128,128,128,.15); }
        .cal-item:hover { background: rgba(128,128,128,.08); }
        .cal-item .jam { width: 3rem; flex-shrink: 0; font-size: .85rem; opacity: .6; }
        .cal-item .titik { width: .6rem; height: .6rem; margin-top: .4rem; flex-shrink: 0; border-radius: 999px; border-left: 0 !important; }
        .cal-item .catatan { display: block; margin-top: .15rem; font-size: .8rem; opacity: .6; }
        .cal-kosong { margin-top: 2rem; opacity: .6; }

        .cal-modal { position: fixed; inset: 0; z-index: 50; display: grid; place-items: center; padding: 1rem; background: rgba(0,0,0,.45); }
        .cal-box { width: 100%; max-width: 26rem; padding: 1.25rem; border-radius: .75rem; background: #fff; color: #262522; box-shadow: 0 10px 40px rgba(0,0,0,.3); }
        .dark .cal-box { background: #252525; color: #e4e2dd; }
        .cal-box label { display: block; margin: .75rem 0 .25rem; font-size: .8rem; opacity: .7; }
        .cal-box input[type=text], .cal-box input[type=date], .cal-box input[type=time], .cal-box textarea {
            width: 100%; padding: .45rem .6rem; color: inherit; background: transparent;
            border: 1px solid rgba(128,128,128,.45); border-radius: .4rem;
        }
        .cal-dots { display: flex; gap: .5rem; }
        .cal-dots button { width: 1.6rem; height: 1.6rem; border-radius: 999px; border: 2px solid transparent; }
        .cal-dots button.pilih { border-color: currentColor; }
        @media (max-width: 700px) { .cal-day { min-height: 4.5rem; } }
    </style>

    <div class="cal" x-data="{
        tampil: 'kalender',
        open: false,
        action: '',
        edit: false,
        form: { title: '', date: '', start_time: '', color: 'blue', notes: '' },
        init() {
            try { this.tampil = localStorage.getItem('kalender-tampil') || 'kalender'; } catch (e) {}
        },
        pilih(mode) {
            this.tampil = mode;
            try { localStorage.setItem('kalender-tampil', mode); } catch (e) {}
        },
        baru(date) {
            this.edit = false;
            this.action = '{{ route('calendar.store') }}';
            this.form = { title: '', date: date, start_time: '', color: 'blue', notes: '' };
            this.open = true;
            this.$nextTick(() => this.$refs.judul.focus());
        },
        ubah(e) {
            this.edit = true;
            this.action = '{{ url('calendar') }}/' + e.id;
            this.form = { title: e.title, date: e.date, start_time: e.start_time, color: e.color, notes: e.notes };
            this.open = true;
        },
    }" @keydown.escape.window="open = false">

        <div class="cal-head">
            <h1>{{ $month->copy()->locale('id')->translatedFormat('F Y') }}</h1>

            <div class="cal-switch">
                <button type="button" class="cal-btn" :class="tampil === 'kalender' && 'aktif'" @click="pilih('kalender')">Kalender</button>
                <button type="button" class="cal-btn" :class="tampil === 'daftar' && 'aktif'" @click="pilih('daftar')">Daftar</button>
            </div>

            <a class="cal-btn" href="{{ route('calendar.index', ['m' => $prev]) }}">←</a>
            <a class="cal-btn" href="{{ route('calendar.index') }}">Hari ini</a>
            <a class="cal-btn" href="{{ route('calendar.index', ['m' => $next]) }}">→</a>
            <button type="button" class="cal-btn" @click="baru('{{ $month->isSameMonth(now('Asia/Jakarta')) ? $today : $month->toDateString() }}')">+ Agenda</button>
        </div>

        {{-- Tampilan kalender --}}
        <div class="cal-grid" x-show="tampil === 'kalender'">
            @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $nama)
                <div class="cal-dow">{{ $nama }}</div>
            @endforeach

            @foreach ($days as $day)
                @php $tanggal = $day->toDateString(); @endphp
                <div class="cal-day {{ $day->month !== $month->month ? 'luar' : '' }} {{ $tanggal === $today ? 'hari-ini' : '' }}"
                     @click="baru('{{ $tanggal }}')">
                    <span class="cal-num">{{ $day->day }}</span>

                    @foreach ($events->get($tanggal, collect()) as $event)
                        <button type="button" class="cal-ev c-{{ $event->color }}"
                                @click.stop="ubah(@js($data($event, $tanggal)))">
                            {{ $event->start_time ? substr($event->start_time, 0, 5).' ' : '' }}{{ $event->title }}
                        </button>
                    @endforeach
                </div>
            @endforeach
        </div>

        {{-- Tampilan daftar --}}
        <div x-show="tampil === 'daftar'" x-cloak>
            @forelse ($daftar as $tanggal => $list)
                <section class="cal-list-day {{ $tanggal === $today ? 'hari-ini' : '' }}">
                    <h2>{{ \Carbon\Carbon::parse($tanggal)->locale('id')->translatedFormat('l, j F Y') }}{{ $tanggal === $today ? ' · Hari ini' : '' }}</h2>

                    @foreach ($list as $event)
                        <button type="button" class="cal-item" @click="ubah(@js($data($event, $tanggal)))">
                            <span class="jam">{{ $event->start_time ? substr($event->start_time, 0, 5) : 'Seharian' }}</span>
                            <span class="titik c-{{ $event->color }}"></span>
                            <span>
                                {{ $event->title }}
                                @if ($event->notes)
                                    <span class="catatan">{{ \Illuminate\Support\Str::limit($event->notes, 90) }}</span>
                                @endif
                            </span>
                        </button>
                    @endforeach
                </section>
            @empty
                <p class="cal-kosong">Belum ada agenda di bulan ini.</p>
            @endforelse
        </div>

        @if ($errors->any())
            <p style="margin-top: 1rem; color: #e05252;">{{ $errors->first() }}</p>
        @endif

        <div class="cal-modal" x-show="open" x-cloak @click.self="open = false">
            <div class="cal-box">
                <form method="POST" :action="action">
                    @csrf
                    <template x-if="edit"><input type="hidden" name="_method" value="PUT"></template>

                    <h2 style="font-weight: 700;" x-text="edit ? 'Ubah agenda' : 'Agenda baru'"></h2>

                    <label>Judul</label>
                    <input type="text" name="title" x-model="form.title" x-ref="judul" required maxlength="255">

                    <div style="display: flex; gap: .75rem;">
                        <div style="flex: 1;">
                            <label>Tanggal</label>
                            <input type="date" name="date" x-model="form.date" required>
                        </div>
                        <div style="flex: 1;">
                            <label>Jam (opsional)</label>
                            <input type="time" name="start_time" x-model="form.start_time">
                        </div>
                    </div>

                    <label>Warna</label>
                    <div class="cal-dots">
                        <input type="hidden" name="color" :value="form.color">
                        @foreach (['blue', 'red', 'green', 'yellow', 'purple', 'gray'] as $warna)
                            <button type="button" class="c-{{ $warna }}" :class="form.color === '{{ $warna }}' && 'pilih'"
                                    @click="form.color = '{{ $warna }}'" title="{{ $warna }}"></button>
                        @endforeach
                    </div>

                    <label>Catatan</label>
                    <textarea name="notes" rows="3" x-model="form.notes" maxlength="2000"></textarea>

                    <div style="display: flex; gap: .5rem; margin-top: 1rem;">
                        <button class="cal-btn" style="background: #d99a1e; color: #fff; border-color: #d99a1e;">Simpan</button>
                        <button type="button" class="cal-btn" @click="open = false">Batal</button>
                    </div>
                </form>

                <form method="POST" :action="action" x-show="edit" style="margin-top: .75rem;"
                      onsubmit="return confirm('Hapus agenda ini?')">
                    @csrf
                    @method('DELETE')
                    <button style="font-size: .85rem; color: #e05252;">Hapus agenda</button>
                </form>
            </div>
        </div>
    </div>
</x-notion-layout>