<x-layouts.app title="Dashboard">
    <x-card class="flex flex-col gap-2">
        <h2 class="text-lg font-semibold text-slate-900">Selamat datang, {{ auth()->user()->name }}</h2>
        <p class="text-slate-600">Akun Anda aktif sebagai {{ auth()->user()->role->label() }}.</p>
    </x-card>

    @if ($pendingUserCount !== null)
        <x-card class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-col gap-1">
                <p class="text-sm text-slate-600">Akun menunggu verifikasi</p>
                <p class="text-3xl font-semibold text-slate-900">{{ $pendingUserCount }}</p>
            </div>
            <x-button :href="route('admin.users.index', ['status' => 'menunggu'])" variant="secondary">Lihat akun</x-button>
        </x-card>
    @endif
</x-layouts.app>
