<x-layouts.app :title="'Instrumen '.$version->version">
    <x-slot:actions>
        <div class="flex flex-wrap gap-2">
            @if ($version->isDraft())
                <form method="POST" action="{{ route('admin.instruments.release', $version) }}" onsubmit="return confirm('Rilis versi ini? Pernyataan tidak bisa diubah lagi dan versi aktif sekarang akan diganti.')">
                    @csrf
                    <x-button>Rilis</x-button>
                </form>
                <form method="POST" action="{{ route('admin.instruments.destroy', $version) }}" onsubmit="return confirm('Hapus draf ini?')">
                    @csrf
                    @method('DELETE')
                    <x-button variant="danger">Hapus draf</x-button>
                </form>
            @elsecan('open-main-data')
                <form method="POST" action="{{ route('admin.instruments.main-data', $version) }}" onsubmit="return confirm('{{ $version->acceptsMainData() ? 'Tutup data utama untuk kuesioner baru?' : 'Buka data utama? Lakukan setelah peneliti menyetujui instrumen dan parameternya.' }}')">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="open" value="{{ $version->acceptsMainData() ? 0 : 1 }}">
                    <x-button :variant="$version->acceptsMainData() ? 'danger' : 'primary'">{{ $version->acceptsMainData() ? 'Tutup data utama' : 'Buka data utama' }}</x-button>
                </form>
            @endif
        </div>
    </x-slot:actions>

    @if ($version->isDraft())
        <x-card class="flex flex-col gap-4">
            <p class="text-sm text-slate-600">Simpan perubahan sebelum merilis. Urutan dan modalitas pernyataan tetap mengikuti SRS.</p>
            <form method="POST" action="{{ route('admin.instruments.update', $version) }}" class="flex flex-col gap-4">
                @csrf
                @method('PUT')
                @foreach ($version->items as $item)
                    @php($field = "texts.{$item->item_key}")
                    <div class="flex flex-col gap-1.5">
                        <label for="{{ $item->item_key }}" class="text-sm font-medium text-slate-700">{{ $item->sort_order }}. {{ $item->modality->label() }} ({{ $item->code }})</label>
                        <textarea id="{{ $item->item_key }}" name="texts[{{ $item->item_key }}]" rows="2" maxlength="500" required @error($field) aria-invalid="true" aria-describedby="{{ $item->item_key }}-error" @enderror @class(['w-full rounded-lg border bg-white px-3 py-2 focus:outline-2 focus:outline-brand-600', 'border-red-500' => $errors->has($field), 'border-slate-300' => ! $errors->has($field)])>{{ old($field, $item->text) }}</textarea>
                        @error($field)
                            <p id="{{ $item->item_key }}-error" class="text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
                <div><x-button>Simpan pernyataan</x-button></div>
            </form>
        </x-card>
    @else
        <x-card class="flex flex-col gap-4">
            <p class="text-sm break-all text-slate-600">Dirilis <x-datetime :value="$version->released_at" />. Checksum: <span class="font-mono">{{ $version->checksum }}</span></p>
            <ol class="divide-y divide-slate-100">
                @foreach ($version->items as $item)
                    <li class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between sm:gap-6">
                        <span class="text-slate-800">{{ $item->sort_order }}. {{ $item->text }}</span>
                        <span class="shrink-0 text-sm text-slate-500">{{ $item->modality->label() }} ({{ $item->code }})</span>
                    </li>
                @endforeach
            </ol>
        </x-card>
    @endif
</x-layouts.app>
