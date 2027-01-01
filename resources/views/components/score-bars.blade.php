@props(['profile'])
<div class="flex flex-col gap-3">
    @foreach (App\Enums\Modality::cases() as $modality)
        <div class="flex flex-col gap-1">
            <div class="flex justify-between text-sm">
                <span class="font-medium text-slate-800">{{ $modality->label() }}</span>
                <span class="text-slate-600">{{ $profile->score($modality) }} / 24</span>
            </div>
            <div class="h-3 rounded-full bg-slate-100 print:border print:border-slate-300">
                <div class="h-3 rounded-full bg-brand-600 print:[print-color-adjust:exact]" style="width: {{ $profile->score($modality) / 24 * 100 }}%"></div>
            </div>
        </div>
    @endforeach
</div>
