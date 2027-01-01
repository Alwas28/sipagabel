<x-layouts.app :title="$title">
    <x-card class="flex max-w-2xl flex-col gap-4">
        <span class="w-fit rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-800">Belum tersedia</span>
        <p class="text-slate-700">{{ $description }}</p>
        <div class="flex flex-col gap-2">
            <h2 class="text-sm font-semibold text-slate-900">Yang akan tersedia</h2>
            <ul class="flex list-disc flex-col gap-1 pl-5 text-sm text-slate-600">
                @foreach ($features as $feature)
                    <li>{{ $feature }}</li>
                @endforeach
            </ul>
        </div>
    </x-card>
</x-layouts.app>
