<x-layouts.app title="Kuesioner">
    <x-slot:actions>
        <x-button :href="route('questionnaires.create')">Buat kuesioner</x-button>
    </x-slot:actions>

    <nav aria-label="Filter status" class="flex flex-wrap gap-2">
        <x-button :href="route('questionnaires.index')" :variant="$status ? 'secondary' : 'primary'">Semua</x-button>
        @foreach (App\Enums\QuestionnaireStatus::cases() as $option)
            <x-button :href="route('questionnaires.index', ['status' => $option->value])" :variant="$status === $option ? 'primary' : 'secondary'">{{ $option->label() }}</x-button>
        @endforeach
    </nav>

    <ul class="flex flex-col divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white shadow-sm">
        @forelse ($questionnaires as $questionnaire)
            <li>
                <a href="{{ route('questionnaires.show', $questionnaire) }}" class="flex flex-wrap items-center justify-between gap-3 p-4 hover:bg-slate-50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-600">
                    <span class="flex min-w-0 flex-col gap-1">
                        <span class="font-medium break-words text-slate-900">{{ $questionnaire->title }}</span>
                        <span class="text-sm text-slate-600">{{ $questionnaire->institution->displayName() }} &middot; {{ $questionnaire->owner->name }}</span>
                        <span class="flex flex-wrap gap-1.5">
                            <x-badge :tone="$questionnaire->status === App\Enums\QuestionnaireStatus::Active ? 'green' : 'slate'">{{ $questionnaire->status->label() }}</x-badge>
                            <x-badge tone="brand">{{ $questionnaire->cohort->label() }}</x-badge>
                            <x-badge>{{ $questionnaire->audience->label() }}</x-badge>
                        </span>
                    </span>
                    <span class="text-sm text-slate-600"><strong class="text-lg text-slate-900">{{ $questionnaire->responses_count }}</strong> pengisian</span>
                </a>
            </li>
        @empty
            <li class="p-8 text-center text-slate-600">Belum ada kuesioner di sini.</li>
        @endforelse
    </ul>

    {{ $questionnaires->links() }}
</x-layouts.app>
