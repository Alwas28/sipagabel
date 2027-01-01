<x-layouts.fill title="Pernyataan" :questionnaire="$questionnaire" :is-trial="$session->is_test">
    <div class="flex flex-col gap-2">
        <div class="flex justify-between text-sm text-slate-600">
            <h1 class="font-medium">Bagian {{ $page }} dari {{ $pageCount }}</h1>
            <span>Nilai setiap pernyataan sendiri-sendiri</span>
        </div>
        <progress value="{{ $page }}" max="{{ $pageCount }}" aria-label="Kemajuan pengisian" class="h-2 w-full overflow-hidden rounded-full bg-slate-200 accent-brand-600 [&::-moz-progress-bar]:bg-brand-600 [&::-webkit-progress-bar]:bg-slate-200 [&::-webkit-progress-value]:bg-brand-600"></progress>
    </div>

    <form method="POST" action="{{ route('fill.statements.update', [$questionnaire, $page]) }}" class="flex flex-col gap-5">
        @csrf
        @if ($returnsToReview)
            <input type="hidden" name="periksa" value="1">
        @endif

        @foreach ($items as $item)
            @php
                $field = "answers.{$item->item_key}";
                $current = old($field, $answers[$item->item_key] ?? null);
            @endphp
            <fieldset id="{{ $item->item_key }}" @error($field) aria-describedby="{{ $item->item_key }}-error" @enderror @class(['rounded-xl border bg-white p-5 shadow-sm', 'border-red-500' => $errors->has($field), 'border-slate-200' => ! $errors->has($field)])>
                <legend class="sr-only">Pernyataan {{ $item->sort_order }}: {{ $item->text }}</legend>
                <p class="pb-4 text-lg text-slate-900" aria-hidden="true">{{ $item->sort_order }}. {{ $item->text }}</p>
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-4">
                    @foreach ($scale as $value => $label)
                        <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-300 px-3 py-3 text-sm hover:bg-slate-50 has-checked:border-brand-600 has-checked:bg-brand-50 has-checked:font-medium has-checked:text-brand-700 has-focus-visible:outline-2 has-focus-visible:outline-brand-600 sm:flex-col sm:gap-2 sm:text-center">
                            <input type="radio" name="answers[{{ $item->item_key }}]" value="{{ $value }}" class="size-4 shrink-0 accent-brand-600" @checked((string) $current === (string) $value)>
                            <span>{{ $value }}. {{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                @error($field)
                    <p id="{{ $item->item_key }}-error" class="pt-3 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </fieldset>
        @endforeach

        {{-- First in the form so that pressing Enter moves forward. --}}
        <div class="flex flex-row-reverse justify-between gap-3">
            <x-button class="px-6 py-3">{{ $returnsToReview || $page === $pageCount ? 'Periksa jawaban' : 'Lanjut' }}</x-button>
            <x-button name="direction" value="back" variant="secondary" class="px-6 py-3" formnovalidate>Kembali</x-button>
        </div>
    </form>
</x-layouts.fill>
