<x-layouts.app title="Sekolah/Kampus">
    <x-slot:actions>
        <x-button :href="route('institutions.create')">Tambah sekolah/kampus</x-button>
    </x-slot:actions>

    <form method="GET" class="flex max-w-md gap-2" role="search">
        <input type="search" name="cari" value="{{ $search }}" aria-label="Cari nama" placeholder="Cari nama" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 focus:outline-2 focus:outline-brand-600">
        <x-button variant="secondary">Cari</x-button>
    </form>

    <ul class="flex flex-col divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white shadow-sm">
        @forelse ($institutions as $institution)
            <li class="flex flex-wrap items-center justify-between gap-3 p-4">
                <div class="flex min-w-0 flex-col gap-1">
                    <span class="font-medium break-words text-slate-900">{{ $institution->name }}</span>
                    <span class="flex flex-wrap items-center gap-2 text-sm text-slate-600">
                        <x-badge tone="brand">{{ $institution->type->label() }}</x-badge>
                        {{ $institution->city ?: 'Kota belum diisi' }} &middot; {{ $institution->questionnaires_count }} kuesioner
                    </span>
                </div>
                <div class="flex gap-2">
                    @can('update', $institution)
                        <x-button :href="route('institutions.edit', $institution)" variant="secondary" aria-label="Ubah {{ $institution->name }}">Ubah</x-button>
                        @if ($institution->questionnaires_count === 0)
                            <form method="POST" action="{{ route('institutions.destroy', $institution) }}" onsubmit="return confirm('Hapus data ini?')">
                                @csrf
                                @method('DELETE')
                                <x-button variant="danger" aria-label="Hapus {{ $institution->name }}">Hapus</x-button>
                            </form>
                        @endif
                    @endcan
                </div>
            </li>
        @empty
            <li class="p-8 text-center text-slate-600">{{ $search === '' ? 'Belum ada sekolah atau kampus.' : 'Tidak ada yang cocok dengan pencarian.' }}</li>
        @endforelse
    </ul>

    {{ $institutions->links() }}
</x-layouts.app>
