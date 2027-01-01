@props(['summary'])
@php
    $percent = fn (float $value): string => Number::format($value, maxPrecision: 1, locale: 'id').'%';
    $fills = ['bg-chart-1 text-white', 'bg-chart-2 text-slate-950', 'bg-chart-3 text-slate-950', 'bg-chart-4 text-slate-950'];
    $start = 0;
@endphp
@if ($summary->total === 0)
    <p class="text-sm text-slate-600">Belum ada data.</p>
@else
    <p class="text-slate-800">
        Hasil terbanyak dari {{ $summary->total }} responden:
        @foreach ($summary->mostFrequent() as $result)
            <strong>{{ $result['rule']->label() }}</strong> ({{ $result['count'] }} orang, {{ $percent($result['percentage']) }}){{ $loop->last ? '.' : ';' }}
        @endforeach
    </p>

    <section class="flex flex-col gap-3">
        <h3 class="text-sm font-semibold text-slate-900">Sebaran hasil</h3>
        <div class="flex h-7 gap-0.5">
            @foreach ($summary->outcomes as $outcome)
                @continue($outcome['count'] === 0)
                @php($tip = $outcome['rule']->label().': '.$outcome['count'].' orang ('.$percent($outcome['percentage']).')')
                <div tabindex="0" role="img" aria-label="{{ $tip }}" style="flex: {{ $outcome['count'] }} 1 0%"
                    class="group relative flex min-w-1 items-center rounded hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 {{ $fills[$loop->index] }}">
                    @if ($outcome['percentage'] >= 15)
                        <span class="px-2 text-xs font-semibold">{{ round($outcome['percentage']) }}%</span>
                    @endif
                    <x-chart-tip :text="$tip" :class="$start + $outcome['percentage'] / 2 < 50 ? 'left-0' : 'right-0'" />
                </div>
                @php($start += $outcome['percentage'])
            @endforeach
        </div>
        <ul class="flex flex-wrap gap-x-5 gap-y-1.5 text-sm text-slate-700">
            @foreach ($summary->outcomes as $outcome)
                <li class="flex items-center gap-2">
                    <span class="size-3 shrink-0 rounded-sm {{ $fills[$loop->index] }}"></span>
                    {{ $outcome['rule']->label() }}@if ($outcome['percentage'] < 15) ({{ $percent($outcome['percentage']) }})@endif
                </li>
            @endforeach
        </ul>
    </section>

    <div class="grid gap-8 md:grid-cols-2">
        <x-column-chart title="Modalitas yang menonjol" note="Jumlah responden. Preferensi campuran dihitung pada kedua modalitasnya."
            :columns="array_map(fn (array $row): array => [
                'label' => $row['label'],
                'value' => (string) $row['count'],
                'height' => $row['count'] / max(1, ...array_column($summary->prominent, 'count')) * 100,
                'tip' => $row['label'].': '.$row['count'].' orang ('.$percent($row['percentage']).')',
            ], $summary->prominent)" />
        <x-column-chart title="Rata-rata skor" note="Dasar grafik adalah skor terendah (6) dan puncaknya skor tertinggi (24)."
            :columns="array_map(fn (array $row): array => [
                'label' => $row['label'],
                'value' => Number::format($row['average'], precision: 1, locale: 'id'),
                'height' => max(0, ($row['average'] - 6) / 18 * 100),
                'tip' => $row['label'].': rata-rata '.Number::format($row['average'], precision: 1, locale: 'id').' dari 24',
            ], $summary->averages)" />
    </div>
@endif
