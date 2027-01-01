@props(['profile', 'session', 'scale'])
<div class="flex flex-col gap-4 text-sm">
    <p class="text-slate-700">
        Setiap skor adalah jumlah enam jawaban. Sistem memakai ambang T = {{ $session->decisionConfig->threshold }} dan selisih D = {{ $session->decisionConfig->tolerance }}:
        modalitas disebut menonjol jika skornya minimal {{ $session->decisionConfig->threshold }} dan selisihnya dari skor tertinggi paling banyak {{ $session->decisionConfig->tolerance }}.
        Aturan yang berlaku: {{ $profile->terminal_rule->value }} ({{ $profile->terminal_rule->label() }}). Versi instrumen {{ $session->instrumentVersion->version }}.
    </p>
    @foreach ($profile->evidence() as $modality => $entries)
        <div class="flex flex-col gap-1">
            <h3 class="font-semibold text-slate-900">{{ App\Enums\Modality::from($modality)->label() }}: {{ $entries->sum('value') }}</h3>
            <ul class="divide-y divide-slate-100">
                @foreach ($entries as $entry)
                    <li class="flex justify-between gap-4 py-1.5 text-slate-700">
                        <span>{{ $entry['text'] }}</span>
                        <span class="shrink-0" title="{{ $scale[$entry['value']] }}">{{ $entry['value'] }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</div>
