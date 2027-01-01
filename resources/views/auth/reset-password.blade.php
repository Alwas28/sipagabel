<x-layouts.guest title="Atur ulang password">
    <form method="POST" action="{{ route('password.store') }}" class="flex flex-col gap-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-field name="email" label="Email" type="email" :value="$email" required autocomplete="username" />
        <x-field name="password" label="Password baru" type="password" hint="Minimal 8 karakter, memuat huruf dan angka." required autocomplete="new-password" />
        <x-field name="password_confirmation" label="Ulangi password baru" type="password" required autocomplete="new-password" />
        <x-button>Simpan password</x-button>
    </form>
</x-layouts.guest>
