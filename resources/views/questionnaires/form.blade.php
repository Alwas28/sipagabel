<x-layouts.app :title="$questionnaire->exists ? 'Ubah kuesioner' : 'Buat kuesioner'">
    @if ($institutions->isEmpty())
        <x-card class="flex max-w-2xl flex-col gap-4">
            <p class="text-slate-700">Belum ada sekolah atau kampus. Tambahkan dulu sebelum membuat kuesioner.</p>
            @can('create', App\Models\Institution::class)
                <div><x-button :href="route('institutions.create')">Tambah sekolah/kampus</x-button></div>
            @endcan
        </x-card>
    @else
        <x-card class="max-w-2xl">
            <form method="POST" action="{{ $questionnaire->exists ? route('questionnaires.update', $questionnaire) : route('questionnaires.store') }}" class="flex flex-col gap-5">
                @csrf
                @if ($questionnaire->exists)
                    @method('PUT')
                @endif

                <x-field name="title" label="Judul" :value="$questionnaire->title" required maxlength="200" />
                <x-textarea name="description" label="Deskripsi untuk responden" :value="$questionnaire->description" maxlength="2000" hint="Tujuan pengisian dan siapa penelitinya." />

                @if ($isLocked)
                    <p class="rounded-lg bg-slate-100 px-4 py-3 text-sm text-slate-700">Sekolah/kampus, sasaran, dan jenis data terkunci karena kuesioner sudah berisi jawaban.</p>
                @else
                    <x-select name="institution_id" label="Sekolah/kampus" placeholder="Pilih sekolah/kampus" :options="$institutions->mapWithKeys(fn ($institution) => [$institution->id => $institution->displayName()])" :selected="$questionnaire->institution_id" required />
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-select name="audience" label="Sasaran" :options="collect(App\Enums\Audience::cases())->mapWithKeys(fn ($audience) => [$audience->value => $audience->label()])" :selected="$questionnaire->audience?->value" required />
                        <x-select name="cohort" label="Jenis data" :options="App\Enums\Cohort::options($acceptsMainData)" :selected="$questionnaire->cohort?->value" required />
                    </div>
                    <div class="flex flex-col gap-1 rounded-lg bg-slate-100 px-4 py-3 text-sm text-slate-700">
                        <p><strong>Pilot</strong>: untuk menguji apakah pernyataan dan batas skornya sudah tepat. Diisi responden sungguhan, tetapi tidak digabung dengan data penelitian.</p>
                        <p><strong>Utama</strong>: untuk data penelitian yang sebenarnya, setelah instrumen disetujui.@unless ($acceptsMainData) Pilihan ini muncul setelah dibuka admin.@endunless</p>
                    </div>
                @endif

                <x-textarea name="groups" label="Kelas/angkatan" :value="$groupNames" rows="5" hint="Satu per baris, misalnya XI IPA 1. Responden memilih dari daftar ini." required />
                <x-textarea name="permission_note" label="Keterangan izin" :value="$questionnaire->permission_note" maxlength="500" rows="2" hint="Wajib untuk siswa: nomor atau tanggal surat izin sekolah/orang tua, atau persetujuan etik." />

                <div class="grid gap-5 sm:grid-cols-2">
                    <x-field name="starts_on" label="Mulai (opsional)" type="date" :value="$questionnaire->starts_on?->toDateString()" />
                    <x-field name="ends_on" label="Berakhir (opsional)" type="date" :value="$questionnaire->ends_on?->toDateString()" />
                </div>

                <div class="flex gap-3">
                    <x-button>Simpan</x-button>
                    <x-button :href="$questionnaire->exists ? route('questionnaires.show', $questionnaire) : route('questionnaires.index')" variant="secondary">Batal</x-button>
                </div>
            </form>
        </x-card>
    @endif
</x-layouts.app>
