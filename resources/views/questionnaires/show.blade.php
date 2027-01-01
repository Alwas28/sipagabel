@php
    use App\Enums\QuestionnaireStatus;
    $statusActions = [
        QuestionnaireStatus::Active->value => $questionnaire->status === QuestionnaireStatus::Draft ? 'Aktifkan' : 'Buka kembali',
        QuestionnaireStatus::Closed->value => $questionnaire->status === QuestionnaireStatus::Archived ? 'Keluarkan dari arsip' : 'Tutup',
        QuestionnaireStatus::Archived->value => 'Arsipkan',
    ];
@endphp
<x-layouts.app :title="$questionnaire->title">
    <x-slot:actions>
        <div class="flex flex-wrap gap-2">
            @can('update', $questionnaire)
                <form method="POST" action="{{ route('questionnaires.trial', $questionnaire) }}">
                    @csrf
                    <x-button variant="secondary">Uji coba</x-button>
                </form>
                <x-button :href="route('questionnaires.edit', $questionnaire)" variant="secondary">Ubah</x-button>
            @endcan
            @foreach ($questionnaire->status->nextStatuses() as $next)
                <form method="POST" action="{{ route('questionnaires.status', $questionnaire) }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="status" value="{{ $next->value }}">
                    <x-button :variant="$next === QuestionnaireStatus::Active ? 'primary' : 'danger'">{{ $statusActions[$next->value] }}</x-button>
                </form>
            @endforeach
        </div>
    </x-slot:actions>

    <x-error-summary />

    <x-card class="flex flex-col gap-5">
        <div class="flex flex-wrap gap-1.5">
            <x-badge :tone="$questionnaire->status === QuestionnaireStatus::Active ? 'green' : 'slate'">{{ $questionnaire->status->label() }}</x-badge>
            <x-badge tone="brand">{{ $questionnaire->cohort->label() }}</x-badge>
            <x-badge>{{ $questionnaire->audience->label() }}</x-badge>
        </div>

        @if ($questionnaire->status === QuestionnaireStatus::Active)
            <div class="flex flex-col gap-1.5">
                <label for="public-url" class="text-sm font-medium text-slate-700">Tautan untuk responden</label>
                <div class="flex flex-wrap gap-2">
                    <input id="public-url" type="text" readonly value="{{ $questionnaire->publicUrl() }}" class="min-w-0 flex-1 rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 font-mono text-sm">
                    <x-button type="button" data-copy="#public-url">Salin</x-button>
                </div>
                <div class="flex flex-wrap items-center gap-4 pt-2">
                    <img src="{{ App\Services\QrCode::dataUri($questionnaire->publicUrl()) }}" alt="Kode QR tautan kuesioner" class="size-36 rounded-lg border border-slate-200 bg-white">
                    <div class="flex flex-wrap gap-2">
                        <x-button :href="route('questionnaires.qr', $questionnaire)" variant="secondary">Cetak QR</x-button>
                        <x-button :href="route('questionnaires.qr.download', $questionnaire)" variant="secondary">Unduh QR (SVG)</x-button>
                    </div>
                </div>
                @unless ($questionnaire->isOpen())
                    <p class="text-sm text-amber-800">Saat ini di luar masa aktif, jadi responden belum bisa mengisi.</p>
                @endunless
            </div>
        @elseif ($questionnaire->status === QuestionnaireStatus::Draft)
            <p class="text-sm text-slate-600">Tautan responden muncul setelah kuesioner diaktifkan. Saat diaktifkan, versi pernyataan dan parameter T/D dikunci.</p>
        @endif

        <dl class="grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
            <div><dt class="text-slate-500">Sekolah/kampus</dt><dd class="text-slate-900">{{ $questionnaire->institution->displayName() }}</dd></div>
            <div><dt class="text-slate-500">Masa aktif</dt><dd class="text-slate-900">{{ $questionnaire->starts_on?->translatedFormat('j M Y') ?? 'Sejak diaktifkan' }} - {{ $questionnaire->ends_on?->translatedFormat('j M Y') ?? 'ditutup manual' }}</dd></div>
            <div><dt class="text-slate-500">Instrumen</dt><dd class="text-slate-900">{{ $questionnaire->instrumentVersion ? $questionnaire->instrumentVersion->version.', T='.$questionnaire->decisionConfig->threshold.', D='.$questionnaire->decisionConfig->tolerance : 'Dikunci saat diaktifkan' }}</dd></div>
            <div><dt class="text-slate-500">Keterangan izin</dt><dd class="break-words text-slate-900">{{ $questionnaire->permission_note ?: '-' }}</dd></div>
            <div><dt class="text-slate-500">Menolak riset</dt><dd class="text-slate-900">{{ $declinedCount }} pengisian</dd></div>
            <div><dt class="text-slate-500">Data uji</dt><dd class="text-slate-900">{{ $testCount }} pengisian</dd></div>
        </dl>
    </x-card>

    <x-card class="flex flex-col gap-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-semibold text-slate-900">Hasil</h2>
            <div class="flex flex-wrap gap-2">
                @can('viewRespondents', $questionnaire)
                    <x-button :href="route('respondents.index', ['kuesioner' => $questionnaire->id])" variant="secondary">Lihat responden</x-button>
                @endcan
                <x-button :href="route('questionnaires.report', $questionnaire)" variant="secondary">Laporan</x-button>
            </div>
        </div>
        <x-profile-summary :summary="$summary" />
        <div class="flex flex-wrap gap-2 items-center border-t border-slate-200 pt-4 text-sm">
            <span class="text-slate-600">Semua pengisian per kelas/angkatan:</span>
            @foreach ($groups as $group)
                <x-badge>{{ $group->name }}: {{ $group->responses_count }}</x-badge>
            @endforeach
        </div>
    </x-card>

    <x-card class="flex flex-col gap-4">
        <h2 class="text-lg font-semibold text-slate-900">Tim peneliti</h2>
        <ul class="flex flex-col gap-3 text-sm">
            <li>{{ $questionnaire->owner->name }} <span class="text-slate-500">(pemilik)</span></li>
            @foreach ($questionnaire->members as $member)
                <li class="flex flex-wrap items-center justify-between gap-2">
                    <span>{{ $member->name }} <span class="text-slate-500">{{ $member->email }}</span></span>
                    @can('manageTeam', $questionnaire)
                        <form method="POST" action="{{ route('questionnaires.members.destroy', [$questionnaire, $member]) }}">
                            @csrf
                            @method('DELETE')
                            <x-button variant="danger" aria-label="Keluarkan {{ $member->name }}">Keluarkan</x-button>
                        </form>
                    @endcan
                </li>
            @endforeach
        </ul>
        @can('manageTeam', $questionnaire)
            <form method="POST" action="{{ route('questionnaires.members.store', $questionnaire) }}" class="flex max-w-lg flex-col gap-3 border-t border-slate-200 pt-4">
                @csrf
                <x-field name="email" label="Undang peneliti lain" type="email" hint="Gunakan email akun yang sudah diverifikasi. Anggota bisa mengelola kuesioner ini." required />
                <div><x-button variant="secondary">Undang</x-button></div>
            </form>
        @endcan
    </x-card>

    @can('delete', $questionnaire)
        <form method="POST" action="{{ route('questionnaires.destroy', $questionnaire) }}" onsubmit="return confirm('Hapus kuesioner ini beserta data ujinya?')">
            @csrf
            @method('DELETE')
            <x-button variant="danger">Hapus kuesioner</x-button>
        </form>
    @endcan
</x-layouts.app>
