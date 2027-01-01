<x-layouts.app title="Dashboard">
    @if ($pendingUserCount)
        <x-card class="flex flex-wrap items-center justify-between gap-4">
            <p class="text-slate-800"><strong>{{ $pendingUserCount }}</strong> akun menunggu verifikasi.</p>
            <x-button :href="route('admin.users.index', ['status' => 'menunggu'])" variant="secondary">Lihat akun</x-button>
        </x-card>
    @endif

    @if ($research)
        <div class="grid gap-4 sm:grid-cols-3">
            @foreach ([
                'Kuesioner aktif' => $research['activeCount'],
                'Total pengisian' => $research['submissionCount'],
                'Pengisian 7 hari terakhir' => $research['weekCount'],
            ] as $label => $count)
                <x-card class="flex flex-col gap-1">
                    <p class="text-sm text-slate-600">{{ $label }}</p>
                    <p class="text-3xl font-semibold text-slate-900">{{ $count }}</p>
                </x-card>
            @endforeach
        </div>

        <x-card class="flex flex-col gap-6">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="flex flex-col gap-1">
                    <h2 class="text-lg font-semibold text-slate-900">Hasil sekilas</h2>
                    <p class="text-sm text-slate-600">Hanya responden yang menyetujui riset.</p>
                </div>
                <form method="GET" class="flex flex-wrap items-end gap-3">
                    <x-select name="versi" label="Versi" :options="$research['versions']->pluck('version', 'id')" :selected="$research['version']->id" />
                    <x-select name="data" label="Jenis data" :options="App\Enums\Cohort::options()" :selected="$research['cohort']->value" />
                    <x-button variant="secondary">Terapkan</x-button>
                </form>
            </div>
            <x-profile-charts :summary="$research['summary']" />
            @if ($research['summary']->total > 0)
                <details class="border-t border-slate-200 pt-4">
                    <summary class="w-fit cursor-pointer text-sm font-medium text-brand-600">Lihat rincian angka</summary>
                    <div class="pt-4"><x-profile-summary :summary="$research['summary']" /></div>
                </details>
            @endif
        </x-card>
    @else
        <x-card>
            <p class="text-slate-700">Selamat datang, {{ auth()->user()->name }}. Menu yang bisa Anda buka ada di sebelah kiri.</p>
        </x-card>
    @endif
</x-layouts.app>
