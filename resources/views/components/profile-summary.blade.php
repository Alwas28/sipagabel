@props(['summary'])
@if ($summary->total === 0)
    <p class="text-sm text-slate-600">Belum ada data.</p>
@else
    <div class="grid gap-6 md:grid-cols-2">
        <div class="flex flex-col gap-3">
            <h3 class="text-sm font-semibold text-slate-900">Sebaran profil ({{ $summary->total }} responden)</h3>
            @foreach ($summary->rules as $rule)
                <div class="flex flex-col gap-1 text-sm">
                    <div class="flex justify-between gap-3">
                        <span class="text-slate-700">{{ $rule['label'] }}</span>
                        <span class="shrink-0 text-slate-600">{{ $rule['count'] }} ({{ Number::format($rule['percentage'], maxPrecision: 1, locale: 'id') }}%)</span>
                    </div>
                    <div class="h-2 rounded-full bg-slate-100 print:border print:border-slate-300">
                        <div class="h-2 rounded-full bg-brand-600 print:[print-color-adjust:exact]" style="width: {{ $rule['percentage'] }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="flex flex-col gap-3">
            <h3 class="text-sm font-semibold text-slate-900">Rata-rata skor (rentang 6-24)</h3>
            @foreach ($summary->averages as $average)
                <div class="flex flex-col gap-1 text-sm">
                    <div class="flex justify-between gap-3">
                        <span class="text-slate-700">{{ $average['label'] }}</span>
                        <span class="text-slate-600">{{ Number::format($average['average'], precision: 1, locale: 'id') }}</span>
                    </div>
                    <div class="h-2 rounded-full bg-slate-100 print:border print:border-slate-300">
                        <div class="h-2 rounded-full bg-brand-600 print:[print-color-adjust:exact]" style="width: {{ max(0, ($average['average'] - 6) / 18 * 100) }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif
