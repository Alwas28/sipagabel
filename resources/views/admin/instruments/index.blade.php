@php use App\Enums\VersionStatus; @endphp
<x-layouts.app title="Instrumen">
    <p class="text-slate-600">Versi dan parameter baru hanya berlaku untuk kuesioner yang diaktifkan setelahnya. Kuesioner yang sudah berjalan tidak berubah.</p>

    <x-card class="flex flex-col gap-4">
        <h2 class="text-lg font-semibold text-slate-900">Versi pernyataan</h2>
        <ul class="flex flex-col divide-y divide-slate-200">
            @foreach ($versions as $version)
                <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-medium text-slate-900">{{ $version->version }}</span>
                        <x-badge :tone="$version->status === VersionStatus::Active ? 'green' : 'slate'">{{ $version->status->label() }}</x-badge>
                        @unless ($version->isDraft())
                            <x-badge :tone="$version->acceptsMainData() ? 'green' : 'amber'">{{ $version->acceptsMainData() ? 'Data utama dibuka' : 'Data utama terkunci' }}</x-badge>
                        @endunless
                    </div>
                    <x-button :href="route('admin.instruments.show', $version)" variant="secondary" aria-label="{{ $version->isDraft() ? 'Ubah' : 'Lihat' }} {{ $version->version }}">{{ $version->isDraft() ? 'Ubah' : 'Lihat' }}</x-button>
                </li>
            @endforeach
        </ul>
        <form method="POST" action="{{ route('admin.instruments.store') }}" class="flex max-w-md flex-col gap-3 border-t border-slate-200 pt-4">
            @csrf
            <x-field name="version" label="Buat draf versi baru" hint="Disalin dari versi aktif. Contoh nama: 2.1" required maxlength="30" />
            <div><x-button variant="secondary">Buat draf</x-button></div>
        </form>
    </x-card>

    <x-card class="flex flex-col gap-4">
        <h2 class="text-lg font-semibold text-slate-900">Parameter keputusan</h2>
        <ul class="flex flex-col divide-y divide-slate-200">
            @foreach ($configs as $config)
                <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <div class="flex flex-col gap-1">
                        <span class="flex flex-wrap items-center gap-2 font-medium text-slate-900">
                            T = {{ $config->threshold }}, D = {{ $config->tolerance }}
                            <x-badge :tone="$config->status === VersionStatus::Active ? 'green' : 'slate'">{{ $config->status->label() }}</x-badge>
                        </span>
                        <span class="text-sm text-slate-600">{{ $config->note }}</span>
                    </div>
                    @if ($config->status !== VersionStatus::Active)
                        <form method="POST" action="{{ route('admin.decision-configs.activate', $config) }}" onsubmit="return confirm('Pakai parameter ini untuk kuesioner yang diaktifkan mulai sekarang?')">
                            @csrf
                            <x-button variant="secondary" aria-label="Aktifkan T {{ $config->threshold }} D {{ $config->tolerance }}">Aktifkan</x-button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
        <form method="POST" action="{{ route('admin.decision-configs.store') }}" class="grid gap-4 border-t border-slate-200 pt-4 sm:grid-cols-2">
            @csrf
            <x-field name="threshold" label="Ambang T (6-24)" type="number" min="6" max="24" required />
            <x-field name="tolerance" label="Selisih D (0-18)" type="number" min="0" max="18" required />
            <div class="sm:col-span-2"><x-field name="note" label="Alasan perubahan" hint="Misalnya hasil pilot dan siapa yang menyetujui." required maxlength="255" /></div>
            <div><x-button variant="secondary">Simpan parameter</x-button></div>
        </form>
    </x-card>
</x-layouts.app>
