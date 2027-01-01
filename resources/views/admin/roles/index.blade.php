<x-layouts.app title="Role Akses">
    <x-slot:actions>
        <x-button :href="route('admin.roles.create')">Tambah role</x-button>
    </x-slot:actions>

    <ul class="flex flex-col divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white shadow-sm">
        @foreach ($roles as $role)
            <li class="flex flex-col gap-3 p-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex min-w-0 flex-col gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-medium break-words text-slate-900">{{ $role->name }}</span>
                        <span class="text-sm text-slate-500">{{ $role->users_count }} pengguna</span>
                        @if ($role->is_default)
                            <span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-800">Role pendaftar baru</span>
                        @endif
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        @if ($role->is_admin)
                            <span class="rounded-full bg-brand-50 px-2 py-0.5 text-xs font-medium text-brand-700">Semua akses</span>
                        @else
                            @forelse ($role->permissions as $granted)
                                <span class="rounded-full bg-brand-50 px-2 py-0.5 text-xs font-medium text-brand-700">{{ $granted->permission->label() }}</span>
                            @empty
                                <span class="text-sm text-slate-500">Belum ada hak akses</span>
                            @endforelse
                        @endif
                    </div>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    @can('update', $role)
                        <x-button :href="route('admin.roles.edit', $role)" variant="secondary" aria-label="Ubah role {{ $role->name }}">Ubah</x-button>
                    @else
                        <span class="text-sm text-slate-500">Terkunci</span>
                    @endcan
                    @can('delete', $role)
                        <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" onsubmit="return confirm('Hapus role ini?')">
                            @csrf
                            @method('DELETE')
                            <x-button variant="danger" aria-label="Hapus role {{ $role->name }}">Hapus</x-button>
                        </form>
                    @endcan
                </div>
            </li>
        @endforeach
    </ul>

    <p class="text-sm text-slate-600">Role yang masih dipakai pengguna tidak bisa dihapus. Pindahkan dulu penggunanya ke role lain lewat menu Pengguna.</p>
</x-layouts.app>
