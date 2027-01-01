<x-layouts.fill title="Kuesioner" :questionnaire="$questionnaire" :is-trial="$isTrial">
    <x-card class="flex flex-col gap-4">
        <div class="flex flex-col gap-1">
            <p class="text-sm text-slate-600">{{ $questionnaire->institution->displayName() }}</p>
            <h1 class="text-2xl font-semibold break-words text-slate-900">{{ $questionnaire->title }}</h1>
        </div>
        @if ($questionnaire->description)
            <p class="break-words whitespace-pre-line text-slate-700">{{ $questionnaire->description }}</p>
        @endif
        <p class="text-slate-700">
            Kuesioner ini menanyakan cara belajar yang Anda sukai, bukan kemampuan Anda. Tidak ada jawaban benar atau salah.
            Pikirkan kebiasaan belajar Anda belakangan ini, lalu pilih seberapa sesuai setiap pernyataan dengan diri Anda.
            Anda boleh memberi nilai tinggi pada lebih dari satu cara. Jawablah semua pernyataan dengan jujur.
        </p>
        <p class="text-sm text-slate-600">Ada 18 pernyataan. Hasilnya langsung tampil setelah Anda mengirim jawaban.</p>
    </x-card>

    @if ($session)
        <x-card class="flex flex-col gap-4">
            <h2 class="text-lg font-semibold text-slate-900">Pengisian belum selesai</h2>
            <p class="text-slate-600">Ada pengisian yang belum dikirim di perangkat ini. Jika itu bukan milik Anda, hapus dan mulai baru.</p>
            <form method="POST" action="{{ route('fill.reset', $questionnaire) }}" class="flex flex-wrap gap-3">
                @csrf
                <x-button :href="route('fill.review', $questionnaire)">Lanjutkan</x-button>
                <x-button variant="danger">Hapus dan mulai baru</x-button>
            </form>
        </x-card>
    @else
        <x-card class="flex flex-col gap-4">
            <h2 class="text-lg font-semibold text-slate-900">Persetujuan ikut penelitian</h2>
            <p class="text-slate-700">
                Jika setuju, Anda diminta mengisi identitas. Jawaban Anda dipakai untuk penelitian tanpa menampilkan identitas,
                dan identitas hanya bisa dilihat tim peneliti kuesioner ini dan admin aplikasi. Keikutsertaan bersifat sukarela.
            </p>
            <p class="text-slate-700">Jika tidak setuju, Anda tetap bisa mengisi dan melihat hasil tanpa memberi identitas. Jawaban Anda tidak dipakai untuk penelitian.</p>
            @if ($questionnaire->audience === App\Enums\Audience::Student)
                <p class="rounded-lg bg-slate-100 px-4 py-3 text-sm text-slate-700">Jika Anda berumur di bawah 18 tahun, pastikan orang tua/wali atau sekolah sudah mengizinkan. Tanyakan kepada guru jika ragu.</p>
            @endif
            <x-error-summary />
            <form method="POST" action="{{ route('fill.start', $questionnaire) }}" class="flex flex-col gap-3 sm:flex-row">
                @csrf
                <x-button name="consent" value="agreed" class="py-3">Saya setuju</x-button>
                <x-button name="consent" value="declined" variant="secondary" class="py-3">Tidak setuju, tetapi ingin mengisi</x-button>
            </form>
        </x-card>
    @endif
</x-layouts.fill>
