@props(['title'])
<x-layouts.base :title="$title">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-6 gap-y-2 px-4 py-3">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-semibold text-brand-600">
                <img src="{{ asset('images/logo.png') }}" alt="" class="size-8">
                {{ config('app.name') }}
            </a>

            <nav aria-label="Menu utama" class="order-last flex w-full gap-1 overflow-x-auto sm:order-none sm:w-auto">
                <x-nav-link route="dashboard">Dashboard</x-nav-link>
                @can('viewAny', App\Models\User::class)
                    <x-nav-link route="admin.users.index" pattern="admin.users.*">Pengguna</x-nav-link>
                @endcan
                <x-nav-link route="account.password.edit">Password</x-nav-link>
            </nav>

            <div class="ml-auto flex min-w-0 items-center gap-3 text-sm">
                <span class="hidden max-w-48 truncate text-slate-600 md:block">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-button variant="secondary">Keluar</x-button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto flex max-w-6xl flex-col gap-6 px-4 py-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold text-slate-900">{{ $title }}</h1>
            {{ $actions ?? '' }}
        </div>

        <x-status />

        {{ $slot }}
    </main>
</x-layouts.base>
