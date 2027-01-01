<x-layouts.fill title="Hasil" :questionnaire="$session->questionnaire" :is-trial="$session->is_test">
    <x-card class="flex flex-col gap-5">
        <div class="flex flex-col gap-2">
            <h1 class="text-sm font-medium text-slate-600">Hasil Anda</h1>
            <p class="text-xl font-semibold text-slate-900">{{ $profile->respondentText() }}</p>
        </div>
        <x-score-bars :profile="$profile" />
        @if ($profile->uniform_flag)
            <p class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900">Semua respons Anda bernilai sama. Ini mungkin mencerminkan preferensi yang merata; Anda dapat memeriksa kembali jawaban bila perlu.</p>
        @endif
    </x-card>

    <x-card class="flex flex-col gap-3">
        <h2 class="text-lg font-semibold text-slate-900">Aktivitas yang Anda beri nilai tertinggi</h2>
        <ul class="flex flex-col gap-3">
            @foreach ($profile->evidence() as $modality => $entries)
                <li>
                    <span class="text-sm font-medium text-slate-600">{{ App\Enums\Modality::from($modality)->label() }}</span>
                    <ul class="list-disc pl-5 text-slate-800">
                        @foreach ($entries->where('value', $entries->max('value'))->take(2) as $entry)
                            <li>{{ $entry['text'] }} ({{ $scale[$entry['value']] }})</li>
                        @endforeach
                    </ul>
                </li>
            @endforeach
        </ul>
        <p class="text-sm text-slate-500">Ini hanya contoh. Hasil dihitung dari keenam jawaban pada setiap modalitas.</p>
    </x-card>

    <x-card class="flex flex-col gap-3">
        <h2 class="text-lg font-semibold text-slate-900">Saran belajar</h2>
        <p class="text-slate-700">Pilih cara belajar sesuai materi dan tujuan Anda, lalu gabungkan beberapa cara, misalnya membaca penjelasan, melihat diagram, berdiskusi, dan berlatih.</p>
        <p class="text-sm text-slate-600">Hasil ini menggambarkan kesukaan menurut jawaban Anda saat ini, bukan ukuran kemampuan atau tipe pembelajar tetap. Preferensi dapat berubah dan memilih satu modalitas saja tidak terbukti menjamin hasil belajar yang lebih baik.</p>
    </x-card>

    <details class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <summary class="cursor-pointer font-semibold text-slate-900">Dasar hasil</summary>
        <div class="pt-4"><x-profile-evidence :profile="$profile" :session="$session" :scale="$scale" /></div>
    </details>

    <x-card class="flex flex-col gap-3 print:hidden">
        <label for="result-url" class="text-sm font-medium text-slate-700">Simpan tautan ini untuk membuka hasil lagi</label>
        <div class="flex flex-wrap gap-2">
            <input id="result-url" type="text" readonly value="{{ route('result.show', $session->result_token) }}" class="min-w-0 flex-1 rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 font-mono text-sm">
            <x-button type="button" data-copy="#result-url" variant="secondary">Salin</x-button>
            <x-button type="button" data-print>Cetak atau simpan PDF</x-button>
        </div>
    </x-card>
</x-layouts.fill>
