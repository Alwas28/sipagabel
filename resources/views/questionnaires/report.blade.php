<x-layouts.base :title="'Laporan '.$questionnaire->title">
    <main class="mx-auto flex max-w-4xl flex-col gap-6 px-4 py-8 print:max-w-none print:p-0">
        <div class="flex gap-3 print:hidden">
            <x-button type="button" data-print>Cetak atau simpan PDF</x-button>
            <x-button :href="url()->previous(route('dashboard'))" variant="secondary">Kembali</x-button>
        </div>

        <header class="flex items-start gap-4 border-b border-slate-300 pb-4">
            <img src="{{ asset('images/logo.png') }}" alt="" class="size-14">
            <div class="flex flex-col gap-1">
                <h1 class="text-2xl font-semibold text-slate-900">Laporan preferensi cara belajar</h1>
                <p class="font-medium">{{ $questionnaire->title }}</p>
                <p class="text-sm text-slate-600">
                    {{ $questionnaire->institution->displayName() }} &middot; Data {{ Str::lower($questionnaire->cohort->label()) }} &middot;
                    @if ($questionnaire->instrumentVersion)
                        Instrumen {{ $questionnaire->instrumentVersion->version }} (T={{ $questionnaire->decisionConfig->threshold }}, D={{ $questionnaire->decisionConfig->tolerance }}) &middot;
                    @endif
                    Dibuat <x-datetime :value="now()" />
                </p>
            </div>
        </header>

        <x-profile-summary :summary="$summary" />

        @foreach ($groups as $group)
            <section class="flex break-inside-avoid flex-col gap-3 border-t border-slate-200 pt-4">
                <h2 class="text-lg font-semibold text-slate-900">{{ $group['name'] }}</h2>
                <x-profile-summary :summary="$group['summary']" />
            </section>
        @endforeach

        <footer class="border-t border-slate-300 pt-4 text-sm text-slate-600">
            Laporan ini hanya memuat responden yang menyetujui riset, tanpa identitas. Hasil menggambarkan kesukaan menurut jawaban
            responden saat mengisi, bukan ukuran kemampuan atau tipe pembelajar tetap. Memilih satu modalitas saja tidak terbukti
            menjamin hasil belajar yang lebih baik.
        </footer>
    </main>
</x-layouts.base>
