<x-layouts.app :title="$role->exists ? 'Ubah role' : 'Tambah role'">
    <x-card class="max-w-2xl">
        <form method="POST" action="{{ $role->exists ? route('admin.roles.update', $role) : route('admin.roles.store') }}" class="flex flex-col gap-6">
            @csrf
            @if ($role->exists)
                @method('PUT')
            @endif

            <x-field name="name" label="Nama role" :value="$role->name" required maxlength="50" autocomplete="off" />

            <fieldset class="flex flex-col gap-2">
                <legend class="pb-2 text-sm font-medium text-slate-700">Hak akses</legend>
                @foreach ($permissions as $permission)
                    <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-200 p-3 hover:bg-slate-50">
                        <input type="checkbox" name="permissions[]" value="{{ $permission->value }}" class="mt-0.5 size-5 accent-brand-600"
                            @checked(in_array($permission->value, $errors->any() ? (array) old('permissions', []) : $granted, true))>
                        <span class="flex flex-col text-sm">
                            <span class="font-medium text-slate-900">{{ $permission->label() }}</span>
                            <span class="text-slate-500">{{ $permission->description() }}</span>
                        </span>
                    </label>
                @endforeach
                @foreach ($errors->get('permissions*') as $messages)
                    <p class="text-sm text-red-700">{{ is_array($messages) ? $messages[0] : $messages }}</p>
                @endforeach
            </fieldset>

            <p class="text-sm text-slate-500">Mengelola Pengguna dan Role Akses hanya bisa dilakukan Admin.</p>

            <div class="flex gap-3">
                <x-button>Simpan</x-button>
                <x-button :href="route('admin.roles.index')" variant="secondary">Batal</x-button>
            </div>
        </form>
    </x-card>
</x-layouts.app>
