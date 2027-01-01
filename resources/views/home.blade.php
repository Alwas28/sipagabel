@php
    $modalities = [
        [
            'name' => 'Visual', 'icon' => 'eye', 'key' => 'v', 'height' => 9, 'short' => 'Lewat penglihatan',
            'lead' => 'Memahami dan mengingat informasi lewat hal yang bisa dilihat.',
            'points' => [
                'Gambar dan diagram' => 'Peta, bagan, dan grafik membantu membayangkan ide dan konsep.',
                'Warna dan penekanan' => 'Stabilo, kode warna, dan variasi huruf membantu memilah informasi.',
            ],
            'example' => 'Melihat presentasi, membaca buku, atau membuat catatan berbentuk mind map.',
        ],
        [
            'name' => 'Auditori', 'icon' => 'ear', 'key' => 'a', 'height' => 6.5, 'short' => 'Lewat pendengaran',
            'lead' => 'Menangkap materi yang disampaikan secara lisan.',
            'points' => [
                'Diskusi dan ceramah' => 'Penjelasan guru, tanya jawab, dan podcast memperkuat pemahaman.',
                'Mengulang dengan suara' => 'Membaca keras atau berbicara kepada diri sendiri membantu mengingat.',
            ],
            'example' => 'Mendengarkan rekaman, mengikuti ceramah, atau berdiskusi dengan teman.',
        ],
        [
            'name' => 'Kinestetik', 'icon' => 'hand', 'key' => 'k', 'height' => 8, 'short' => 'Lewat gerak dan praktik',
            'lead' => 'Memahami sesuatu dengan melakukan dan mengalaminya langsung.',
            'points' => [
                'Belajar dengan melakukan' => 'Eksperimen, simulasi, dan proyek membuat materi lebih mudah dipahami.',
                'Menyentuh dan bergerak' => 'Alat peraga, olahraga, tari, atau drama melibatkan tubuh saat belajar.',
            ],
            'example' => 'Praktik langsung, memakai alat peraga, atau mengerjakan proyek.',
        ],
    ];
    $faces = [
        ...$modalities,
        [
            'name' => 'Lebih dari satu', 'icon' => 'sliders', 'key' => 'mix', 'short' => 'Gabungan beberapa cara',
            'lead' => 'Anda tidak harus memilih satu cara saja.',
            'points' => [
                'Preferensi campuran' => 'Dua cara belajar bisa sama-sama menonjol dengan skor yang berdekatan.',
                'Relatif merata' => 'Ketiga cara juga bisa sama-sama disukai.',
            ],
            'example' => 'Melihat diagram, mendiskusikannya, lalu mempraktikkannya.',
        ],
    ];
    $steps = [
        'Buat akun' => 'Daftar sebagai peneliti dengan nama, email, dan password.',
        'Tunggu verifikasi' => 'Admin memeriksa akun Anda. Setelah disetujui, Anda bisa masuk.',
        'Buat kuesioner' => 'Pilih sekolah atau kampus, coba dulu kuesionernya, lalu aktifkan.',
        'Bagikan' => 'Kirim tautan atau tempel QR code. Hasilnya terkumpul di dashboard.',
    ];
    $team = [
        ['name' => 'Hendra Nelva Saputra', 'role' => 'Project Manager', 'photo' => 'hendra-nelva-saputra'],
        ['name' => 'Alwas Muis', 'role' => 'Web Developer', 'photo' => 'alwas-muis'],
        ['name' => 'Salim', 'role' => 'Assessment Specialist', 'photo' => 'salim'],
    ];
@endphp
<x-layouts.base>
    <div class="overflow-x-clip">
        <div class="bg-brand-900 text-white">
            <header class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4">
                <a href="{{ route('home') }}" class="flex items-center gap-3 font-semibold">
                    <span class="rounded-lg bg-white p-1"><img src="{{ asset('images/logo.png') }}" alt="" class="size-8"></span>
                    {{ config('app.name') }}
                </a>
                <nav aria-label="Utama" class="flex items-center gap-6 text-sm font-medium">
                    <a href="#cara-belajar" class="hidden hover:underline md:block">Cara belajar</a>
                    <a href="#panduan" class="hidden hover:underline md:block">Panduan</a>
                    <a href="#tim" class="hidden hover:underline md:block">Tim</a>
                    @auth
                        <x-button :href="route('dashboard')" variant="secondary">Dashboard</x-button>
                    @else
                        <x-button :href="route('login')" variant="secondary">Masuk</x-button>
                    @endauth
                </nav>
            </header>

            <main class="mx-auto grid max-w-6xl items-center gap-4 px-4 pt-10 pb-16 lg:grid-cols-[1fr_1.15fr] lg:pt-6 lg:pb-20">
                <div class="flex flex-col items-start gap-6">
                    <h1 class="text-4xl leading-tight font-semibold text-balance sm:text-5xl">Kenali cara belajar yang Anda sukai</h1>
                    <p class="max-w-lg text-lg text-brand-100">
                        {{ config('app.name') }} mengumpulkan jawaban lewat kuesioner dan menampilkan preferensi Visual, Auditori, dan
                        Kinestetik. Hasilnya menjadi bahan refleksi tentang cara belajar.
                    </p>
                    <div class="flex flex-wrap gap-3">
                        @auth
                            <x-button :href="route('dashboard')" variant="secondary" class="px-5 py-3">Buka dashboard</x-button>
                        @else
                            <x-button :href="route('register')" variant="secondary" class="px-5 py-3">Daftar sebagai peneliti</x-button>
                        @endauth
                        <a href="#cara-belajar" class="rounded-lg border border-white/40 px-5 py-3 text-sm font-medium hover:bg-white/10">Lihat tiga cara belajar</a>
                    </div>
                    <p class="text-sm text-brand-100">Responden tidak perlu akun. Gunakan tautan kuesioner dari peneliti.</p>
                </div>

                <div class="scene" data-scene role="img" aria-label="Ilustrasi: enam pernyataan untuk tiap cara belajar membentuk tiga balok skor Visual, Auditori, dan Kinestetik.">
                    <div class="scene-floor" aria-hidden="true">
                        <x-solid class="solid-base" :x="0" :y="0" :width="20" :depth="17" :height="1" />
                        @foreach ($modalities as $modality)
                            <x-solid class="solid-{{ $modality['key'] }} solid-rise" :x="1.25 + $loop->index * 6.25" :y="1.5" :width="5" :depth="5" :height="$modality['height']" :label="$modality['name']" :icon="$modality['icon']" style="--delay: {{ $loop->index * 140 }}ms" />
                            @for ($tile = 0; $tile < 6; $tile++)
                                <x-solid class="solid-{{ $modality['key'] }}" :x="1.25 + $loop->index * 6.25 + ($tile % 2) * 2.7" :y="7.7 + intdiv($tile, 2) * 2.8" :width="2.3" :depth="2.3" :height="0.6" />
                            @endfor
                        @endforeach
                    </div>
                </div>
            </main>
        </div>

        <section id="cara-belajar" class="mx-auto grid max-w-6xl scroll-mt-4 items-center gap-10 px-4 py-20 lg:grid-cols-[1fr_1.3fr] lg:gap-20">
            <div class="flex flex-col gap-6">
                <h2 class="text-3xl font-semibold text-balance text-brand-900">Tiga cara menerima informasi</h2>
                <p class="text-slate-700">
                    Setiap orang punya kesukaan sendiri saat belajar, dan boleh menyukai lebih dari satu cara. Hasil kuesioner menggambarkan
                    kesukaan saat mengisi, bukan kemampuan atau tipe yang tetap.
                </p>
                <div data-cube-controls hidden class="flex flex-col gap-2">
                    @foreach ($faces as $modality)
                        <button type="button" data-cube-to="{{ $loop->index }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                            class="flex cursor-pointer items-center gap-3 rounded-xl border border-transparent px-4 py-3 text-left hover:bg-white focus-visible:outline-2 focus-visible:outline-brand-600 aria-pressed:border-slate-200 aria-pressed:bg-white aria-pressed:shadow-sm">
                            <span class="face-{{ $modality['key'] }} rounded-lg p-2 text-white"><x-icon :name="$modality['icon']" /></span>
                            <span>
                                <span class="block font-semibold text-slate-900">{{ $modality['name'] }}</span>
                                <span class="block text-sm text-slate-600">{{ $modality['short'] }}</span>
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="cube" data-cube>
                <div class="cube-body">
                    @foreach ($faces as $modality)
                        <article class="cube-face face-{{ $modality['key'] }} flex flex-col gap-5 p-6 text-white sm:p-9" style="--face: {{ $loop->index }}">
                            <x-icon :name="$modality['icon']" class="size-14" />
                            <div class="flex flex-col gap-2">
                                <h3 class="text-2xl font-semibold">{{ $modality['name'] }}</h3>
                                <p class="text-lg">{{ $modality['lead'] }}</p>
                            </div>
                            <dl class="grid gap-4 sm:grid-cols-2">
                                @foreach ($modality['points'] as $term => $detail)
                                    <div class="flex flex-col gap-1">
                                        <dt class="font-semibold">{{ $term }}</dt>
                                        <dd>{{ $detail }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                            <p class="mt-auto border-t border-white/30 pt-4">Contoh: {{ Str::lcfirst($modality['example']) }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section id="panduan" class="scroll-mt-4 bg-white py-20">
            <div class="mx-auto flex max-w-6xl flex-col gap-10 px-4">
                <div class="flex max-w-xl flex-col gap-3">
                    <h2 class="text-3xl font-semibold text-balance text-brand-900">Dari akun sampai hasil</h2>
                    <p class="text-slate-700">Panduan singkat untuk peneliti yang ingin mengumpulkan data dari siswa atau mahasiswa.</p>
                </div>
                <ol class="stairs">
                    @foreach ($steps as $title => $detail)
                        <li class="stair" style="--step: {{ $loop->index }}">
                            <span class="text-3xl font-semibold text-brand-100" aria-hidden="true">{{ $loop->iteration }}</span>
                            <h3 class="text-lg font-semibold">{{ $title }}</h3>
                            <p class="text-brand-100">{{ $detail }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        <section id="tim" class="mx-auto flex max-w-6xl scroll-mt-4 flex-col gap-10 px-4 py-20">
            <h2 class="text-3xl font-semibold text-brand-900">Tim {{ config('app.name') }}</h2>
            <ul class="grid gap-10 sm:grid-cols-3 sm:gap-6">
                @foreach ($team as $member)
                    <li class="person" data-tilt>
                        <div class="person-card">
                            <img src="{{ asset('images/tim/'.$member['photo'].'.webp') }}" alt="Foto {{ $member['name'] }}" loading="lazy" class="person-photo">
                            <div class="person-name">
                                <h3 class="font-semibold text-slate-900">{{ $member['name'] }}</h3>
                                <p class="text-sm text-slate-600">{{ $member['role'] }}</p>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>

        <footer class="bg-brand-900 text-brand-100">
            <div class="mx-auto grid max-w-6xl gap-8 px-4 py-12 sm:grid-cols-3">
                <div class="flex flex-col gap-2">
                    <p class="font-semibold text-white">{{ config('app.name') }}</p>
                    <p class="text-sm">Jl. KH. Ahmad Dahlan, Kendari, Indonesia 93117</p>
                </div>
                <div class="flex flex-col items-start gap-2 text-sm">
                    <p class="font-semibold text-white">Kontak</p>
                    <a href="tel:+6287722672246" class="hover:underline">+62 877 2267 2246</a>
                    <a href="mailto:sipagabel@gmail.com" class="hover:underline">sipagabel@gmail.com</a>
                </div>
                <div class="flex flex-col gap-2 text-sm">
                    <p class="font-semibold text-white">Hak kekayaan intelektual</p>
                    <p>Program komputer "Sistem Pakar Gaya Belajar (sipagabel.com)", nomor pencatatan 000768598.</p>
                    <p>&copy; 2024 Tim {{ config('app.name') }}</p>
                </div>
            </div>
        </footer>
    </div>
</x-layouts.base>
