@props(['title'])
<x-layouts.base :title="$title">
    <header class="sticky top-0 z-10 flex items-center gap-3 border-b border-slate-200 bg-white px-4 py-3 lg:hidden">
        <button type="button" popovertarget="sidebar" aria-label="Buka menu" class="cursor-pointer rounded-lg p-2 text-slate-700 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-brand-600">
            <x-icon name="menu" />
        </button>
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-semibold text-brand-600">
            <img src="{{ asset('images/logo.png') }}" alt="" class="size-8">
            {{ config('app.name') }}
        </a>
    </header>

    {{-- A native popover on small screens; always visible from the lg breakpoint. --}}
    <aside id="sidebar" popover class="fixed inset-y-0 right-auto left-0 m-0 h-full max-h-none w-64 flex-col gap-6 border-r border-slate-200 bg-white p-4 text-slate-800 backdrop:bg-slate-900/40 open:flex lg:flex">
        <div class="flex items-center justify-between">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-2 text-lg font-semibold text-brand-600">
                <img src="{{ asset('images/logo.png') }}" alt="" class="size-9">
                {{ config('app.name') }}
            </a>
            <button type="button" popovertarget="sidebar" popovertargetaction="hide" aria-label="Tutup menu" class="cursor-pointer rounded-lg p-2 text-slate-600 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-brand-600 lg:hidden">
                <x-icon name="close" />
            </button>
        </div>

        <nav aria-label="Menu utama" class="flex flex-1 flex-col gap-1 overflow-y-auto">
            <x-nav-link route="dashboard" icon="dashboard">Dashboard</x-nav-link>
            @can('viewAny', App\Models\User::class)
                <x-nav-link route="admin.users.index" pattern="admin.users.*" icon="users">Pengguna</x-nav-link>
            @endcan
            <x-nav-link route="account.password.edit" icon="key">Ubah password</x-nav-link>
        </nav>

        <div class="flex flex-col gap-3 border-t border-slate-200 pt-4">
            <div class="flex min-w-0 flex-col px-2 text-sm">
                <span class="truncate font-medium text-slate-900">{{ auth()->user()->name }}</span>
                <span class="truncate text-slate-500">{{ auth()->user()->role->label() }}</span>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <x-button variant="secondary" class="w-full gap-2"><x-icon name="logout" /> Keluar</x-button>
            </form>
        </div>
    </aside>

    <main class="lg:pl-64">
        <div class="mx-auto flex max-w-6xl flex-col gap-6 px-4 py-8 lg:px-8">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h1 class="text-2xl font-semibold text-slate-900">{{ $title }}</h1>
                {{ $actions ?? '' }}
            </div>

            <x-status />

            {{ $slot }}
        </div>
    </main>
</x-layouts.base>
