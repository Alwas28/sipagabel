<x-layouts.guest title="Lupa password" description="Masukkan email akun Anda untuk menerima tautan atur ulang password.">
    <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-4">
        @csrf
        <x-field name="email" label="Email" type="email" required autofocus autocomplete="username" />
        <x-button>Kirim tautan</x-button>
    </form>

    <x-slot:footer>
        <a href="{{ route('login') }}" class="font-medium text-brand-600 hover:underline">Kembali ke halaman masuk</a>
    </x-slot:footer>
</x-layouts.guest>
