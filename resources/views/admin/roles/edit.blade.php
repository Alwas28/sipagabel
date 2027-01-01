<x-layouts.app title="Role Akses">
    <p class="max-w-3xl text-slate-600">
        Atur menu yang bisa digunakan Peneliti. Perubahan berlaku untuk semua akun Peneliti yang sudah diverifikasi.
        Untuk mengubah peran seseorang, buka <a href="{{ route('admin.users.index') }}" class="font-medium text-brand-600 hover:underline">Pengguna</a>.
    </p>

    <form method="POST" action="{{ route('admin.roles.update') }}" class="flex max-w-3xl flex-col gap-4">
        @csrf
        @method('PUT')

        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-slate-700">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-semibold">Hak akses</th>
                        <th scope="col" class="w-24 px-4 py-3 text-center font-semibold">Admin</th>
                        <th scope="col" class="w-28 px-4 py-3 text-center font-semibold">Peneliti</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($permissions as $permission)
                        <tr>
                            <th scope="row" class="px-4 py-3 font-normal">
                                <label for="{{ $permission->value }}" class="flex flex-col">
                                    <span class="font-medium text-slate-900">{{ $permission->label() }}</span>
                                    <span class="text-slate-500">{{ $permission->description() }}</span>
                                </label>
                            </th>
                            <td class="px-4 py-3 text-center text-slate-500">Selalu</td>
                            <td class="px-4 py-3 text-center">
                                <input id="{{ $permission->value }}" type="checkbox" name="permissions[]" value="{{ $permission->value }}" class="size-5 accent-brand-600" @checked(in_array($permission->value, $granted, true))>
                            </td>
                        </tr>
                    @endforeach
                    <tr>
                        <th scope="row" class="px-4 py-3 font-normal">
                            <span class="block font-medium text-slate-900">Arsip 1.0</span>
                            <span class="text-slate-500">Diizinkan per akun lewat menu Pengguna</span>
                        </th>
                        <td class="px-4 py-3 text-center text-slate-500">Selalu</td>
                        <td class="px-4 py-3 text-center text-slate-500">Per akun</td>
                    </tr>
                    <tr>
                        <th scope="row" class="px-4 py-3 font-normal">
                            <span class="block font-medium text-slate-900">Administrasi</span>
                            <span class="text-slate-500">Pengguna, Role Akses, Instrumen, dan Log Aktivitas</span>
                        </th>
                        <td class="px-4 py-3 text-center text-slate-500">Selalu</td>
                        <td class="px-4 py-3 text-center text-slate-500">Tidak</td>
                    </tr>
                </tbody>
            </table>
        </div>

        @if ($errors->any())
            <p class="text-sm text-red-700">{{ $errors->first() }}</p>
        @endif

        <div><x-button>Simpan</x-button></div>
    </form>
</x-layouts.app>
