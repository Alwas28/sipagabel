<x-layouts.app :title="$institution->exists ? 'Ubah sekolah/kampus' : 'Tambah sekolah/kampus'">
    <x-card class="max-w-lg">
        <form method="POST" action="{{ $institution->exists ? route('institutions.update', $institution) : route('institutions.store') }}" class="flex flex-col gap-4">
            @csrf
            @if ($institution->exists)
                @method('PUT')
            @endif
            <x-field name="name" label="Nama resmi" :value="$institution->name" hint="Tulis lengkap, misalnya SMA Negeri 2 Kendari." required maxlength="150" />
            <x-field name="city" label="Kota/kabupaten" :value="$institution->city" maxlength="100" />
            <x-select name="type" label="Jenis" :options="collect(App\Enums\InstitutionType::cases())->mapWithKeys(fn ($type) => [$type->value => $type->label()])" :selected="$institution->type?->value" required />
            <div class="flex gap-3">
                <x-button>Simpan</x-button>
                <x-button :href="route('institutions.index')" variant="secondary">Batal</x-button>
            </div>
        </form>
    </x-card>

    @if ($mergeTargets->isNotEmpty())
        <x-card class="flex max-w-lg flex-col gap-4">
            <div class="flex flex-col gap-1">
                <h2 class="text-lg font-semibold text-slate-900">Gabungkan data ganda</h2>
                <p class="text-sm text-slate-600">Semua kuesioner {{ $institution->name }} dipindahkan ke pilihan di bawah, lalu data ini dihapus.</p>
            </div>
            <form method="POST" action="{{ route('institutions.merge', $institution) }}" class="flex flex-col gap-4" onsubmit="return confirm('Gabungkan data ini? Tindakan ini tidak bisa dibatalkan.')">
                @csrf
                <x-select name="target_id" label="Gabungkan ke" placeholder="Pilih sekolah/kampus" :options="$mergeTargets->mapWithKeys(fn ($target) => [$target->id => $target->displayName()])" required />
                <div><x-button variant="danger">Gabungkan</x-button></div>
            </form>
        </x-card>
    @endif
</x-layouts.app>
