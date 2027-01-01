<x-layouts.app title="Responden">
    <x-card class="flex flex-col gap-4">
        <form method="GET" class="grid items-end gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-select name="kuesioner" label="Kuesioner" placeholder="Semua kuesioner" :options="$questionnaires->mapWithKeys(fn ($option) => [$option->id => $option->title.' - '.$option->institution->name])" :selected="$questionnaire?->id" />
            @if ($groups)
                <x-select name="kelas" label="Kelas/angkatan" placeholder="Semua" :options="$groups" :selected="$groupId ?: null" />
            @endif
            <x-select name="data" label="Jenis data" placeholder="Pilot dan Utama" :options="collect(App\Enums\Cohort::cases())->mapWithKeys(fn ($option) => [$option->value => $option->descriptiveLabel()])" :selected="$cohort?->value" />
            <x-select name="profil" label="Hasil" placeholder="Semua hasil" :options="collect(App\Enums\TerminalRule::cases())->mapWithKeys(fn ($option) => [$option->value => $option->label()])" :selected="$rule?->value" />
            @if ($showsIdentity)
                <input type="hidden" name="identitas" value="1">
                <x-field name="cari" label="Nama atau NIM/NIS" type="search" :value="$search" />
            @endif
            <div><x-button variant="secondary">Terapkan</x-button></div>
        </form>

        <div class="flex flex-wrap items-center gap-3 border-t border-slate-200 pt-4 text-sm text-slate-600">
            @if ($showsIdentity)
                <x-button :href="request()->fullUrlWithoutQuery(['identitas', 'cari', 'page'])" variant="secondary">Sembunyikan identitas</x-button>
                <span>Identitas sedang tampil dan tercatat di log aktivitas.</span>
            @elseif ($canViewIdentity)
                <x-button :href="request()->fullUrlWithQuery(['identitas' => 1, 'page' => null])" variant="secondary">Tampilkan identitas</x-button>
                <span>Setiap pembukaan identitas dicatat.</span>
            @elseif ($questionnaire)
                <span>Identitas hanya bisa dilihat tim peneliti kuesioner ini dan admin.</span>
            @else
                <span>Pilih satu kuesioner untuk memfilter kelas atau melihat identitas.</span>
            @endif
        </div>
    </x-card>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm" tabindex="0" role="region" aria-label="Daftar responden">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                <tr>
                    <th scope="col" class="px-4 py-3 font-medium">{{ $showsIdentity ? 'Responden' : 'Kode' }}</th>
                    <th scope="col" class="px-4 py-3 font-medium">Kuesioner</th>
                    <th scope="col" class="px-4 py-3 font-medium">Kelas/angkatan</th>
                    <th scope="col" class="px-4 py-3 font-medium">Hasil</th>
                    <th scope="col" class="px-4 py-3 text-right font-medium">V</th>
                    <th scope="col" class="px-4 py-3 text-right font-medium">A</th>
                    <th scope="col" class="px-4 py-3 text-right font-medium">K</th>
                    <th scope="col" class="px-4 py-3 font-medium">Dikirim</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($sessions as $session)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <a href="{{ route('respondents.show', [$session, ...($showsIdentity ? ['identitas' => 1] : [])]) }}" class="font-medium whitespace-nowrap text-brand-600 hover:underline">{{ $showsIdentity ? ($session->participant?->name ?? 'Tanpa identitas') : $session->code }}</a>
                            @if ($showsIdentity && $session->participant)
                                <div class="text-slate-500">{{ $session->participant->student_number }}</div>
                            @endif
                            <div class="flex flex-wrap gap-1 pt-1 empty:hidden">
                                @if ($session->is_test)<x-badge tone="amber">Uji</x-badge>@endif
                                @unless ($session->consentsToResearch())<x-badge>Menolak riset</x-badge>@endunless
                                @if ($session->superseded_at)<x-badge>Diganti</x-badge>@endif
                                @if ($session->profile->uniform_flag)<x-badge tone="amber">Jawaban seragam</x-badge>@endif
                            </div>
                        </td>
                        <td class="px-4 py-3 text-slate-700">{{ $session->questionnaire->title }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ $session->group?->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ $session->profile->summary() }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $session->profile->score_v }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $session->profile->score_a }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $session->profile->score_k }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-slate-600"><x-datetime :value="$session->submitted_at" /></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-8 text-center text-slate-600">Belum ada pengisian yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $sessions->links() }}
</x-layouts.app>
