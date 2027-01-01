<x-layouts.base>
    <main class="mx-auto flex min-h-screen max-w-3xl flex-col items-center justify-center gap-6 px-4 py-12 text-center">
        <img src="{{ asset('images/logo.png') }}" alt="" class="size-20">
        <h1 class="text-3xl font-semibold text-brand-900 sm:text-4xl">Kenali preferensi cara belajar</h1>
        <p class="max-w-xl text-lg text-slate-600">
            {{ config('app.name') }} membantu peneliti mengumpulkan data preferensi belajar Visual, Auditori, dan Kinestetik.
            Informasi ini dapat menjadi bahan refleksi tentang cara belajar.
        </p>
        <div class="flex flex-wrap justify-center gap-3">
            @auth
                <x-button :href="route('dashboard')">Buka dashboard</x-button>
            @else
                <x-button :href="route('login')">Masuk</x-button>
                <x-button :href="route('register')" variant="secondary">Daftar sebagai peneliti</x-button>
            @endauth
        </div>
        <p class="text-sm text-slate-500">Responden tidak perlu akun. Gunakan tautan kuesioner dari peneliti.</p>
    </main>
</x-layouts.base>
