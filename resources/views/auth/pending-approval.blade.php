<x-layouts.guest title="Menunggu verifikasi">
    <p class="text-slate-600">
        Akun <strong class="break-words text-slate-800">{{ auth()->user()->email }}</strong> belum aktif.
        Admin perlu memverifikasinya sebelum Anda bisa membuat kuesioner.
    </p>
    <form method="POST" action="{{ route('logout') }}" class="flex flex-wrap gap-3">
        @csrf
        <x-button :href="route('approval.pending')">Periksa lagi</x-button>
        <x-button variant="secondary">Keluar</x-button>
    </form>
</x-layouts.guest>
