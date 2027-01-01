@props(['title', 'note', 'columns'])
<section class="flex flex-col gap-3">
    <div class="flex flex-col gap-1">
        <h3 class="text-sm font-semibold text-slate-900">{{ $title }}</h3>
        <p class="text-sm text-slate-600">{{ $note }}</p>
    </div>
    <div class="mt-auto flex border-b border-slate-300 pt-6">
        @foreach ($columns as $column)
            <div tabindex="0" role="img" aria-label="{{ $column['tip'] }}" class="group relative flex h-40 flex-1 flex-col items-center justify-end rounded focus-visible:outline-2 focus-visible:outline-brand-600">
                <div class="relative w-6 rounded-t bg-brand-600 group-hover:bg-brand-700" style="height: {{ round($column['height'], 1) }}%">
                    <span class="absolute bottom-full left-1/2 -translate-x-1/2 pb-1 text-sm font-semibold text-slate-900">{{ $column['value'] }}</span>
                </div>
                <x-chart-tip :text="$column['tip']" :class="$loop->last ? 'right-0' : 'left-0'" />
            </div>
        @endforeach
    </div>
    <div class="flex text-sm text-slate-700" aria-hidden="true">
        @foreach ($columns as $column)
            <span class="flex-1 text-center">{{ $column['label'] }}</span>
        @endforeach
    </div>
</section>
