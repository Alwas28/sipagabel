<x-layouts.app title="Ubah password">
    <x-card class="max-w-lg">
        <form method="POST" action="{{ route('account.password.update') }}" class="flex flex-col gap-4">
            @csrf
            @method('PUT')
            <x-field name="current_password" label="Password saat ini" type="password" required autocomplete="current-password" />
            <x-field name="password" label="Password baru" type="password" hint="Minimal 8 karakter, memuat huruf dan angka." required autocomplete="new-password" />
            <x-field name="password_confirmation" label="Ulangi password baru" type="password" required autocomplete="new-password" />
            <div><x-button>Simpan</x-button></div>
        </form>
    </x-card>
</x-layouts.app>
