<x-layouts.app :title="$session->code">
    <x-slot:actions>
        <div class="flex flex-wrap gap-2">
            @can('viewIdentity', $session->questionnaire)
                @if (! $showsIdentity && $session->consentsToResearch())
                    <x-button :href="route('respondents.show', [$session, 'identitas' => 1])" variant="secondary">Tampilkan identitas</x-button>
                @endif
            @endcan
            @can('reopenResponses', $session->questionnaire)
                @if ($session->active_key)
                    <form method="POST" action="{{ route('respondents.reopen', $session) }}" onsubmit="return confirm('Buka ulang pengisian ini? Jawaban lama tetap disimpan tetapi tidak dihitung lagi.')">
                        @csrf
                        <x-button variant="danger">Buka ulang pengisian</x-button>
                    </form>
                @endif
            @endcan
        </div>
    </x-slot:actions>

    <x-card class="flex flex-col gap-4">
        <div class="flex flex-wrap gap-1.5">
            <x-badge tone="brand">{{ $session->cohort->label() }}</x-badge>
            @unless ($session->consentsToResearch())<x-badge>Menolak riset</x-badge>@endunless
            @if ($session->superseded_at)<x-badge>Diganti</x-badge>@endif
            @if ($profile->uniform_flag)<x-badge tone="amber">Jawaban seragam</x-badge>@endif
        </div>
        <dl class="grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
            @if ($participant)
                <div><dt class="text-slate-500">Nama</dt><dd class="text-slate-900">{{ $participant->name }}</dd></div>
                <div><dt class="text-slate-500">NIM/NIS</dt><dd class="text-slate-900">{{ $participant->student_number }}</dd></div>
                <div><dt class="text-slate-500">Umur</dt><dd class="text-slate-900">{{ $participant->age }} tahun</dd></div>
                <div><dt class="text-slate-500">Email</dt><dd class="break-all text-slate-900">{{ $participant->email ?? '-' }}</dd></div>
            @endif
            <div><dt class="text-slate-500">Kuesioner</dt><dd class="text-slate-900">{{ $session->questionnaire->title }}</dd></div>
            <div><dt class="text-slate-500">Sekolah/kampus</dt><dd class="text-slate-900">{{ $session->questionnaire->institution->displayName() }}</dd></div>
            <div><dt class="text-slate-500">Kelas/angkatan</dt><dd class="text-slate-900">{{ $session->group?->name ?? '-' }}</dd></div>
            <div><dt class="text-slate-500">Dikirim</dt><dd class="text-slate-900"><x-datetime :value="$session->submitted_at" /></dd></div>
        </dl>
    </x-card>

    <x-card class="flex flex-col gap-4">
        <h2 class="text-lg font-semibold text-slate-900">{{ $profile->summary() }}</h2>
        <x-score-bars :profile="$profile" />
    </x-card>

    <x-card class="flex flex-col gap-4">
        <h2 class="text-lg font-semibold text-slate-900">Dasar hasil</h2>
        <x-profile-evidence :profile="$profile" :session="$session" :scale="$scale" />
    </x-card>
</x-layouts.app>
