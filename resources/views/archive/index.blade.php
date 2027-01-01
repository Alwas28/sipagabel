<x-layouts.app title="Arsip 1.0">
    <p class="text-slate-600">Data versi lama, hanya untuk dibaca. Skalanya berbeda dari versi 2.0, jadi keduanya tidak boleh digabung atau dibandingkan langsung.</p>

    <x-card class="flex flex-col gap-4">
        <form method="GET" class="grid items-end gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-select name="kuesioner" label="Kuesioner" placeholder="Semua kuesioner" :options="$questionnaires->mapWithKeys(fn ($option) => [$option->id => $option->name.' ('.$option->responses_count.')'])" :selected="request()->integer('kuesioner') ?: null" />
            <x-select name="kategori" label="Kategori" placeholder="Semua kategori" :options="$categories" :selected="request('kategori')" />
            <x-select name="pertama" label="Pengisian" placeholder="Semua pengisian" :options="['1' => 'Hanya pengisian pertama']" :selected="request()->boolean('pertama') ? '1' : null" />
            @if ($showsIdentity)
                <input type="hidden" name="identitas" value="1">
                <x-field name="cari" label="Nama atau NIM/NIS" type="search" :value="$search" />
            @endif
            <div><x-button variant="secondary">Terapkan</x-button></div>
        </form>

        <p class="text-sm text-slate-700">
            <strong>{{ $totals->sum() }}</strong> pengisian:
            @foreach ($categories as $category)
                {{ $category }} {{ $totals[$category] ?? 0 }}{{ $loop->last ? '.' : ',' }}
            @endforeach
            {{ $tieCount }} di antaranya punya jumlah jawaban terbanyak yang seri.
        </p>

        <div class="flex flex-wrap items-end gap-3 border-t border-slate-200 pt-4">
            @if ($showsIdentity)
                <x-button :href="request()->fullUrlWithoutQuery(['identitas', 'cari', 'page'])" variant="secondary">Sembunyikan identitas</x-button>
            @else
                <x-button :href="request()->fullUrlWithQuery(['identitas' => 1, 'page' => null])" variant="secondary">Tampilkan identitas</x-button>
            @endif
            <form method="POST" action="{{ route('archive.export', request()->only(['kuesioner', 'kategori', 'pertama'])) }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <x-select name="separator" label="Pemisah kolom" :options="App\Services\CsvDownload::SEPARATORS" selected=";" />
                <x-button variant="secondary">Unduh CSV tanpa identitas</x-button>
            </form>
        </div>
    </x-card>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm" tabindex="0" role="region" aria-label="Data versi 1.0">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                <tr>
                    <th scope="col" class="px-4 py-3 font-medium">{{ $showsIdentity ? 'Responden' : 'ID' }}</th>
                    <th scope="col" class="px-4 py-3 font-medium">Kuesioner</th>
                    <th scope="col" class="px-4 py-3 font-medium">Jawaban (19)</th>
                    <th scope="col" class="px-4 py-3 font-medium">Kategori</th>
                    <th scope="col" class="px-4 py-3 font-medium">Dikirim</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($responses as $response)
                    <tr>
                        <td class="px-4 py-3 text-slate-900">
                            {{ $showsIdentity ? $response->name : $response->id }}
                            @if ($showsIdentity)
                                <div class="text-slate-500">{{ $response->student_number }}, {{ $response->age }} tahun</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-slate-700">{{ $response->questionnaire->name }}</td>
                        <td class="px-4 py-3 font-mono text-slate-700">{{ $response->answers }}</td>
                        <td class="px-4 py-3 text-slate-700">
                            {{ $response->category }}
                            <div class="flex flex-wrap gap-1 pt-1 empty:hidden">
                                @if ($response->is_tie)<x-badge tone="amber">Seri</x-badge>@endif
                                @if ($response->fill_order > 1)<x-badge>Pengisian ke-{{ $response->fill_order }}</x-badge>@endif
                            </div>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-slate-600"><x-datetime :value="$response->submitted_at" /></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-600">Tidak ada data yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $responses->links() }}
</x-layouts.app>
