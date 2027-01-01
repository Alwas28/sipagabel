<x-layouts.app title="Pengguna">
    <x-slot:actions>
        <x-button :href="route('admin.users.create')">Tambah pengguna</x-button>
    </x-slot:actions>

    <nav aria-label="Filter pengguna" class="flex gap-2">
        <x-button :href="route('admin.users.index')" :variant="$onlyPending ? 'secondary' : 'primary'">Semua</x-button>
        <x-button :href="route('admin.users.index', ['status' => 'menunggu'])" :variant="$onlyPending ? 'primary' : 'secondary'">
            Menunggu verifikasi ({{ $pendingUserCount }})
        </x-button>
    </nav>

    <ul class="flex flex-col divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white shadow-sm">
        @forelse ($users as $account)
            <li class="flex flex-col gap-3 p-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex min-w-0 flex-col gap-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-medium break-words text-slate-900">{{ $account->name }}</span>
                        <span class="rounded-full bg-brand-50 px-2 py-0.5 text-xs font-medium text-brand-700">{{ $account->role->label() }}</span>
                        @if ($account->isApproved())
                            <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-800">Aktif</span>
                        @else
                            <span class="rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-800">Menunggu verifikasi</span>
                        @endif
                        @if ($account->can_view_archive && ! $account->isAdmin())
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">Arsip 1.0</span>
                        @endif
                    </div>
                    <span class="text-sm break-all text-slate-600">{{ $account->email }}</span>
                </div>

                <div class="flex flex-wrap gap-2">
                    @can('manageAccess', $account)
                        <form method="POST" action="{{ $account->isApproved() ? route('admin.users.approval.destroy', $account) : route('admin.users.approval.store', $account) }}">
                            @csrf
                            @if ($account->isApproved())
                                @method('DELETE')
                                <x-button variant="danger" aria-label="Cabut akses {{ $account->name }}">Cabut akses</x-button>
                            @else
                                <x-button aria-label="Verifikasi {{ $account->name }}">Verifikasi</x-button>
                            @endif
                        </form>
                    @endcan
                    <x-button :href="route('admin.users.edit', $account)" variant="secondary" aria-label="Ubah {{ $account->name }}">Ubah</x-button>
                    @can('delete', $account)
                        <form method="POST" action="{{ route('admin.users.destroy', $account) }}" onsubmit="return confirm('Hapus akun ini? Tindakan ini tidak bisa dibatalkan.')">
                            @csrf
                            @method('DELETE')
                            <x-button variant="danger" aria-label="Hapus {{ $account->name }}">Hapus</x-button>
                        </form>
                    @endcan
                </div>
            </li>
        @empty
            <li class="p-8 text-center text-slate-600">Tidak ada akun yang menunggu verifikasi.</li>
        @endforelse
    </ul>

    {{ $users->links() }}
</x-layouts.app>
