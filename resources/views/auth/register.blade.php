<x-layouts.guest title="Daftar sebagai peneliti" description="Akun baru bisa digunakan setelah diverifikasi admin.">
    <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-4">
        @csrf
        <x-field name="name" label="Nama lengkap" required autofocus autocomplete="name" />
        <x-field name="email" label="Email" type="email" required autocomplete="username" />
        <x-field name="password" label="Password" type="password" hint="Minimal 8 karakter, memuat huruf dan angka." required autocomplete="new-password" />
        <x-field name="password_confirmation" label="Ulangi password" type="password" required autocomplete="new-password" />
        <x-button>Daftar</x-button>
    </form>

    <x-slot:footer>
        Sudah punya akun? <a href="{{ route('login') }}" class="font-medium text-brand-600 hover:underline">Masuk</a>
    </x-slot:footer>
</x-layouts.guest>
