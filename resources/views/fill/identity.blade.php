<x-layouts.fill title="Identitas" :questionnaire="$questionnaire" :is-trial="$session->is_test">
    <x-card class="flex flex-col gap-5">
        <div class="flex flex-col gap-1">
            <h1 class="text-xl font-semibold text-slate-900">{{ $session->consentsToResearch() ? 'Identitas Anda' : 'Kelas atau angkatan' }}</h1>
            @unless ($session->consentsToResearch())
                <p class="text-slate-600">Anda memilih tidak ikut penelitian, jadi nama dan nomor identitas tidak diminta.</p>
            @endunless
        </div>
        <form method="POST" action="{{ route('fill.identity.update', $questionnaire) }}" class="flex flex-col gap-4">
            @csrf
            @if ($session->consentsToResearch())
                <x-field name="name" label="Nama lengkap" :value="$participant?->name" required maxlength="150" autocomplete="off" />
                <x-field name="student_number" label="{{ $questionnaire->audience === App\Enums\Audience::Student ? 'NIS/NISN' : 'NIM' }}" :value="$participant?->student_number" required maxlength="30" autocomplete="off" />
                <x-field name="age" label="Umur (tahun)" type="number" :value="$participant?->age" required min="10" max="100" inputmode="numeric" />
            @endif
            <x-select name="questionnaire_group_id" label="Kelas/angkatan" placeholder="Pilih kelas/angkatan" :options="$groups" :selected="$session->questionnaire_group_id" required />
            @if ($session->consentsToResearch())
                <x-field name="email" label="Email (opsional)" type="email" :value="$participant?->email" hint="Untuk menerima tautan hasil Anda." autocomplete="off" />
            @endif
            <div class="flex justify-end"><x-button class="w-full py-3 sm:w-auto">Lanjut ke pernyataan</x-button></div>
        </form>
    </x-card>
</x-layouts.fill>
