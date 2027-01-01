<x-layouts.app :title="$account->exists ? 'Ubah pengguna' : 'Tambah pengguna'">
    <x-card class="max-w-lg">
        <form method="POST" action="{{ $account->exists ? route('admin.users.update', $account) : route('admin.users.store') }}" class="flex flex-col gap-4">
            @csrf
            @if ($account->exists)
                @method('PUT')
            @endif

            <x-field name="name" label="Nama lengkap" :value="$account->name" required autocomplete="off" />
            <x-field name="email" label="Email" type="email" :value="$account->email" required autocomplete="off" />

            @if (! $account->exists || auth()->user()->can('manageAccess', $account))
                <div class="flex flex-col gap-1.5">
                    <label for="role_id" class="text-sm font-medium text-slate-700">Role</label>
                    <select id="role_id" name="role_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-base focus:outline-2 focus:outline-brand-600">
                        @foreach ($roles as $role)
                            <option value="{{ $role->id }}" @selected((int) old('role_id', $account->role_id ?? $roles->firstWhere('is_default', true)?->id) === $role->id)>{{ $role->name }}</option>
                        @endforeach
                    </select>
                    @error('role_id')
                        <p class="text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>

                <input type="hidden" name="can_view_archive" value="0">
                <label class="flex items-start gap-2 text-sm">
                    <input type="checkbox" name="can_view_archive" value="1" class="mt-0.5 size-4 accent-brand-600" @checked(old('can_view_archive', $account->can_view_archive))>
                    <span>Izinkan melihat arsip data 1.0 <span class="text-slate-500">(di luar hak akses role)</span></span>
                </label>
            @endif

            <x-field name="password" :label="$account->exists ? 'Password baru' : 'Password'" type="password"
                :hint="$account->exists ? 'Kosongkan jika tidak ingin mengubah password.' : 'Minimal 8 karakter, memuat huruf dan angka.'"
                :required="! $account->exists" autocomplete="new-password" />
            <x-field name="password_confirmation" label="Ulangi password" type="password" :required="! $account->exists" autocomplete="new-password" />

            <div class="flex gap-3">
                <x-button>Simpan</x-button>
                <x-button :href="route('admin.users.index')" variant="secondary">Batal</x-button>
            </div>
        </form>
    </x-card>
</x-layouts.app>
