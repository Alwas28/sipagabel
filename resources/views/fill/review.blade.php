<x-layouts.fill title="Periksa jawaban" :questionnaire="$questionnaire" :is-trial="$session->is_test">
    <div class="flex flex-col gap-1">
        <h1 class="text-2xl font-semibold text-slate-900">Periksa jawaban Anda</h1>
        <p class="text-slate-600">Setelah dikirim, jawaban tidak bisa diubah.</p>
    </div>

    <x-error-summary />

    @if ($isUniform)
        <p class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Semua respons Anda bernilai sama. Ini mungkin mencerminkan preferensi yang merata; Anda dapat memeriksa kembali jawaban bila perlu.
        </p>
    @endif

    @foreach ($pages as $index => $items)
        <section class="rounded-xl border border-slate-200 bg-white shadow-sm" aria-label="Bagian {{ $index + 1 }}">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3">
                <h2 class="text-sm font-semibold text-slate-700">Bagian {{ $index + 1 }}</h2>
                <a href="{{ route('fill.statements', [$questionnaire, $index + 1, 'periksa' => 1]) }}" class="text-sm font-medium text-brand-600 hover:underline" aria-label="Ubah bagian {{ $index + 1 }}">Ubah</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @foreach ($items as $item)
                    <li class="flex flex-col gap-1 px-5 py-3 sm:flex-row sm:items-center sm:justify-between sm:gap-6">
                        <span class="text-slate-800">{{ $item->sort_order }}. {{ $item->text }}</span>
                        <span class="shrink-0 text-sm font-medium text-brand-700">{{ $answers[$item->item_key] }}. {{ $scale[$answers[$item->item_key]] }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach

    <form method="POST" action="{{ route('fill.submit', $questionnaire) }}" class="flex justify-end">
        @csrf
        <input type="hidden" name="session_id" value="{{ $session->code }}">
        <input type="hidden" name="submission_token" value="{{ $session->submission_token }}">
        <input type="hidden" name="instrument_version" value="{{ $session->instrumentVersion->version }}">
        <input type="hidden" name="config_id" value="{{ $session->decisionConfig->config_key }}">
        @foreach ($pages->flatten() as $item)
            <input type="hidden" name="responses[{{ $loop->index }}][item_id]" value="{{ $item->item_key }}">
            <input type="hidden" name="responses[{{ $loop->index }}][value]" value="{{ $answers[$item->item_key] }}">
        @endforeach
        <x-button class="w-full px-6 py-3 sm:w-auto">Kirim jawaban</x-button>
    </form>
</x-layouts.fill>
