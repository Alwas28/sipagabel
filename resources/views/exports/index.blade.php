<x-layouts.app title="Ekspor Data">
    <x-card class="flex flex-col gap-4">
        <h2 class="text-lg font-semibold text-slate-900">Data yang tersedia</h2>
        @if ($counts->isEmpty())
            <p class="text-sm text-slate-600">Belum ada data riset yang bisa diekspor.</p>
        @else
            <ul class="flex flex-col gap-1 text-sm text-slate-700">
                @foreach ($counts as $count)
                    <li>{{ $versions->find($count->instrument_version_id)?->version }}, {{ App\Enums\Cohort::from($count->cohort)->label() }}: <strong>{{ $count->total }}</strong> responden</li>
                @endforeach
            </ul>
        @endif
        <p class="text-sm text-slate-600">Berkas tidak memuat nama, NIM/NIS, umur, email, atau kelas. Data uji, responden yang menolak riset, dan pengisian yang sudah diganti tidak ikut.</p>
    </x-card>

    <x-card class="max-w-2xl">
        <form method="POST" action="{{ route('exports.store') }}" class="flex flex-col gap-4">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                <x-select name="instrument_version_id" label="Versi instrumen" :options="$versions->pluck('version', 'id')" required />
                <x-select name="cohort" label="Jenis data" :options="['pilot' => 'Pilot', 'main' => 'Utama']" required />
            </div>
            <x-select name="questionnaire_id" label="Kuesioner" placeholder="Semua kuesioner yang bisa saya lihat" :options="$questionnaires->mapWithKeys(fn ($option) => [$option->id => $option->title.' - '.$option->institution->name])" />
            <x-select name="separator" label="Pemisah kolom" :options="App\Services\CsvDownload::SEPARATORS" selected=";" required />
            <div><x-button>Unduh CSV</x-button></div>
        </form>
    </x-card>

    <details class="rounded-xl border border-slate-200 bg-white p-6 text-sm shadow-sm">
        <summary class="cursor-pointer font-semibold text-slate-900">Arti kolom</summary>
        <dl class="grid gap-x-6 gap-y-2 pt-4 sm:grid-cols-[12rem_1fr]">
            @foreach ([
                'session_code' => 'Kode acak setiap pengisian',
                'questionnaire_code' => 'Kode pada tautan kuesioner',
                'audience' => 'siswa atau mahasiswa',
                'cohort' => 'pilot atau main (utama)',
                'is_test' => 'Selalu 0 karena data uji tidak diekspor',
                'T, D' => 'Ambang dan selisih yang dipakai saat menghitung',
                'timestamp' => 'Waktu kirim beserta zona waktunya',
                'I01 sampai I18' => 'Jawaban 1 (sangat tidak sesuai) sampai 4 (sangat sesuai)',
                'score_V, score_A, score_K' => 'Skor tiap modalitas, 6 sampai 24',
                'H' => 'Modalitas yang menonjol, misalnya VA; kosong jika tidak ada',
                'terminal_rule' => 'R21 tidak ada, R22 satu, R23 dua, R24 tiga modalitas menonjol',
                'uniform_flag' => '1 jika semua jawaban bernilai sama',
            ] as $column => $meaning)
                <dt class="font-mono text-slate-900">{{ $column }}</dt>
                <dd class="text-slate-600">{{ $meaning }}</dd>
            @endforeach
        </dl>
    </details>
</x-layouts.app>
