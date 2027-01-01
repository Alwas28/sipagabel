<x-layouts.base :title="'QR '.$questionnaire->title">
    <main class="mx-auto flex max-w-2xl flex-col items-center gap-6 px-4 py-8 text-center print:max-w-none">
        <div class="flex gap-3 print:hidden">
            <x-button type="button" data-print>Cetak atau simpan PDF</x-button>
            <x-button :href="route('questionnaires.show', $questionnaire)" variant="secondary">Kembali</x-button>
        </div>
        <p class="text-slate-600">{{ $questionnaire->institution->displayName() }}</p>
        <h1 class="text-3xl font-semibold break-words text-slate-900">{{ $questionnaire->title }}</h1>
        <p class="text-lg text-slate-700">Pindai dengan kamera HP untuk mengisi kuesioner.</p>
        <img src="{{ App\Services\QrCode::dataUri($questionnaire->publicUrl()) }}" alt="Kode QR tautan kuesioner" class="w-full max-w-md bg-white">
        <p class="font-mono text-xl break-all text-slate-900">{{ $questionnaire->publicUrl() }}</p>
    </main>
</x-layouts.base>
