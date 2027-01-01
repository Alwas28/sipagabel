@props(['title', 'description' => null])
<x-layouts.base :title="$title">
    <main class="mx-auto flex min-h-screen w-full max-w-md flex-col justify-center gap-6 px-4 py-10">
        <a href="{{ route('home') }}" class="flex items-center justify-center gap-3 text-xl font-semibold text-brand-600">
            <img src="{{ asset('images/logo.png') }}" alt="" class="size-10">
            {{ config('app.name') }}
        </a>

        <x-card class="flex flex-col gap-6">
            <div class="flex flex-col gap-1">
                <h1 class="text-xl font-semibold text-slate-900">{{ $title }}</h1>
                @if ($description)
                    <p class="text-sm text-slate-600">{{ $description }}</p>
                @endif
            </div>

            <x-status />

            {{ $slot }}
        </x-card>

        @isset($footer)
            <p class="text-center text-sm text-slate-600">{{ $footer }}</p>
        @endisset
    </main>
</x-layouts.base>
