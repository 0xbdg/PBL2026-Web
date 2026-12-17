<x-layout>
    <x-slot:title>Data Wisatawan</x-slot:title>

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Data Wisatawan</h1>
            <p class="text-sm text-slate-500">Daftar wisatawan dan status sesi relaksasi.</p>
        </div>
        <a href="{{ route('wisatawan.create') }}"
           class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow hover:bg-emerald-700">
            + Sesi Baru
        </a>
    </div>

    @if ($keyword !== '')
        <p class="text-sm text-slate-500">Hasil pencarian untuk <span class="font-semibold text-slate-700">"{{ $keyword }}"</span></p>
    @endif

    <div x-data="{
            status: '{{ $status }}',
            loading: false,

            filter(value) {
                const url = new URL(window.location.href);
                url.searchParams.delete('page');
                value ? url.searchParams.set('status', value) : url.searchParams.delete('status');
                this.load(url);
            },

            async load(url, push = true) {
                const y = window.scrollY;
                const card = this.$refs.card;

                // kunci tinggi card: hanya boleh naik, tidak turun
                card.style.minHeight = Math.max(card.offsetHeight, parseFloat(card.style.minHeight) || 0) + 'px';

                this.loading = true;
                try {
                    const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                    const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
                    this.$refs.tbody.innerHTML = doc.querySelector('#tbody-sesi').innerHTML;
                    this.$refs.pagination.innerHTML = doc.querySelector('#pagination-sesi').innerHTML;
                    this.status = new URL(url).searchParams.get('status') ?? '';
                    if (push) history.pushState({}, '', url);
                } catch (e) {
                    window.location.href = url; // fallback: reload biasa
                    return;
                } finally {
                    this.loading = false;
                }

                // kembalikan posisi scroll
                this.$nextTick(() => window.scrollTo(0, y));
            }
        }"
        @popstate.window="load(new URL(window.location.href), false)"
        class="space-y-4">

        <div x-ref="card" class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-3 font-semibold">#</th>
                            <th class="px-6 py-3 font-semibold">Wisatawan</th>
                            <th class="px-6 py-3 font-semibold">Lokasi Spa</th>
                            <th class="px-6 py-3 font-semibold">Tanggal Sesi</th>
                            <th class="px-6 py-3 font-semibold">Perangkat</th>
                            <th class="px-6 py-3 font-semibold">Klasifikasi Terakhir</th>

                            {{-- Status Sesi + filter --}}
                            <th class="px-6 py-3 font-semibold">
                                <div x-data="{
                                        open: false, top: 0, left: 0,
                                        toggle() {
                                            const r = $refs.btn.getBoundingClientRect();
                                            this.top = r.bottom + 8;
                                            this.left = r.left;
                                            this.open = !this.open;
                                        }
                                     }"
                                     @click.outside="open = false"
                                     @scroll.window="open = false"
                                     @resize.window="open = false"
                                     class="inline-block normal-case">

                                    <button x-ref="btn" type="button" @click="toggle()"
                                            class="inline-flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider"
                                            :class="status !== '' ? 'text-emerald-600' : 'text-slate-500 hover:text-slate-700'">
                                        Status Sesi
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 4h18l-7 8v6l-4 2v-8L3 4z" />
                                        </svg>
                                        <span x-show="status !== ''" style="display: none;" class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                    </button>

                                    <div x-show="open" x-transition.opacity style="display: none;"
                                         :style="`top: ${top}px; left: ${left}px`"
                                         class="fixed z-50 w-36 overflow-hidden rounded-xl bg-white text-sm shadow-lg ring-1 ring-slate-200">
                                        @foreach (['' => 'Semua', 'aktif' => 'Aktif', 'selesai' => 'Selesai'] as $value => $label)
                                            <button type="button"
                                                    @click="open = false; filter('{{ $value }}')"
                                                    class="flex w-full items-center justify-between px-4 py-2 text-left font-medium hover:bg-slate-50"
                                                    :class="status === '{{ $value }}' ? 'text-emerald-600' : 'text-slate-600'">
                                                {{ $label }}
                                                <svg x-show="status === '{{ $value }}'" style="display: none;" class="h-4 w-4"
                                                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                                </svg>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            </th>

                            <th class="px-6 py-3 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>

                    <tbody x-ref="tbody" id="tbody-sesi" style="overflow-anchor: none;"
                           :class="loading && 'opacity-50 pointer-events-none transition-opacity'"
                           class="divide-y divide-slate-100">
                        @forelse ($daftarSesi as $sesi)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-6 py-3 text-slate-400">{{ $daftarSesi->firstItem() + $loop->index }}</td>
                                <td class="px-6 py-3 font-medium text-slate-800">{{ $sesi->nama_wisatawan }}</td>
                                <td class="px-6 py-3 text-slate-600">{{ $sesi->lokasi_resort }}</td>
                                <td class="whitespace-nowrap px-6 py-3 text-slate-600">{{ $sesi->tanggal_sesi->format('d M Y') }}</td>
                                <td class="px-6 py-3">{{ $sesi->device_id }}</td>
                                <td class="px-6 py-3">
                                    @if ($sesi->latestLog)
                                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $sesi->latestLog->badge_class }}">
                                            {{ $sesi->latestLog->status_klasifikasi }} &middot; {{ number_format($sesi->latestLog->tingkat_relaksasi, 0) }}%
                                        </span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-6 py-3">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset
                                        {{ $sesi->status_sesi === 'aktif' ? 'bg-emerald-100 text-emerald-700 ring-emerald-200' : 'bg-slate-100 text-slate-600 ring-slate-200' }}">
                                        {{ ucfirst($sesi->status_sesi) }}
                                    </span>
                                </td>

                                <td class="px-6 py-3 text-right">
                                    <div class="flex items-center justify-end gap-3">
                                        @if ($sesi->status_sesi === 'aktif')
                                            <a href="{{ route('wisatawan.edit', $sesi) }}"
                                               class="inline-flex items-center gap-1 font-medium text-emerald-600 hover:text-emerald-800 transition-colors">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg>
                                                Edit
                                            </a>
                                        @else
                                            <span class="inline-flex items-center gap-1 font-medium text-slate-400 cursor-not-allowed" title="Sesi selesai tidak dapat diedit">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                                </svg>
                                                Terkunci
                                            </span>
                                        @endif

                                        <div x-data="{ openDeleteModal: false }">
                                            <button type="button" @click="openDeleteModal = true" class="inline-flex items-center gap-1 font-medium text-red-600 hover:text-red-800 transition-colors">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                                Hapus
                                            </button>

                                            <div x-show="openDeleteModal"
                                                 x-transition.opacity
                                                 class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4"
                                                 style="display: none;">

                                                <div @click.outside="openDeleteModal = false"
                                                     class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-xl border border-slate-100 text-center space-y-4">

                                                    <div class="w-12 h-12 rounded-full bg-red-100 text-red-600 flex items-center justify-center mx-auto">
                                                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                        </svg>
                                                    </div>

                                                    <div>
                                                        <h3 class="text-base font-bold text-slate-900">Hapus Data Sesi?</h3>
                                                        <p class="text-xs text-slate-500 mt-1">Apakah Anda yakin ingin menghapus data sesi ini? Tindakan ini tidak dapat dibatalkan.</p>
                                                    </div>

                                                    <div class="flex items-center gap-3 pt-2">
                                                        <button type="button" @click="openDeleteModal = false" class="w-full py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold transition-all">
                                                            Batal
                                                        </button>

                                                        <form action="{{ route('wisatawan.destroy', $sesi) }}" method="POST" class="w-full">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="w-full py-2.5 bg-red-600 hover:bg-red-700 text-white rounded-xl text-xs font-semibold shadow-sm shadow-red-200 transition-all">
                                                                Ya, Hapus
                                                            </button>
                                                        </form>
                                                    </div>

                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-10 text-center text-slate-400">Data wisatawan tidak ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div x-ref="pagination" id="pagination-sesi"
             @click="const a = $event.target.closest('a'); if (a) { $event.preventDefault(); load(new URL(a.href)); }">
            {{ $daftarSesi->links() }}
        </div>
    </div>
</x-layout>
