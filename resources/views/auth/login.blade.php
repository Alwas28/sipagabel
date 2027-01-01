<x-layouts.guest title="Masuk">
    <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-4">
        @csrf
        <x-field name="email" label="Email" type="email" required autofocus autocomplete="username" />
        <x-field name="password" label="Password" type="password" required autocomplete="current-password" />
        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
            <label class="flex items-center gap-2">
                <input type="checkbox" name="remember" value="1" class="size-4 accent-brand-600">
                Ingat saya
            </label>
            <a href="{{ route('password.request') }}" class="text-brand-600 hover:underline">Lupa password?</a>
        </div>
        <x-button>Masuk</x-button>
    </form>

    <x-slot:footer>
        Belum punya akun? <a href="{{ route('register') }}" class="font-medium text-brand-600 hover:underline">Daftar sebagai peneliti</a>
    </x-slot:footer>
</x-layouts.guest>
