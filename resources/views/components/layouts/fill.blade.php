@props(['title', 'questionnaire', 'isTrial' => false])
<x-layouts.base :title="$title">
    <main class="mx-auto flex min-h-screen w-full max-w-2xl flex-col gap-6 px-4 py-6 sm:py-10">
        <header class="flex items-center gap-3">
            <img src="{{ asset('images/logo.png') }}" alt="" class="size-10">
            <div class="flex min-w-0 flex-col">
                <span class="font-semibold text-brand-600">{{ config('app.name') }}</span>
                <span class="truncate text-sm text-slate-600">{{ $questionnaire->title }}</span>
            </div>
        </header>
        @if ($isTrial)
            <p class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">Mode uji coba. Pengisian ini tidak masuk data penelitian.</p>
        @endif
        {{ $slot }}
    </main>
</x-layouts.base>
