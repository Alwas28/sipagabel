<x-layouts.app title="Log Aktivitas">
    <form method="GET" class="flex max-w-md items-end gap-2">
        <div class="flex-1"><x-select name="tindakan" label="Tindakan" placeholder="Semua tindakan" :options="App\Models\AuditLog::EVENTS" :selected="$event" /></div>
        <x-button variant="secondary">Terapkan</x-button>
    </form>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm" tabindex="0" role="region" aria-label="Log aktivitas">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-slate-600">
                <tr>
                    <th scope="col" class="px-4 py-3 font-medium">Waktu</th>
                    <th scope="col" class="px-4 py-3 font-medium">Pengguna</th>
                    <th scope="col" class="px-4 py-3 font-medium">Tindakan</th>
                    <th scope="col" class="px-4 py-3 font-medium">Rincian</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($logs as $log)
                    <tr>
                        <td class="px-4 py-3 whitespace-nowrap text-slate-600"><x-datetime :value="$log->created_at" /></td>
                        <td class="px-4 py-3 text-slate-900">{{ $log->user?->name ?? 'Akun terhapus' }}<div class="text-slate-500">{{ $log->actor_role }}</div></td>
                        <td class="px-4 py-3 text-slate-900">{{ $log->label() }}</td>
                        <td class="px-4 py-3 text-slate-600">
                            @if ($log->questionnaire)<div>{{ $log->questionnaire->title }}</div>@endif
                            @if ($log->responseSession)<div>{{ $log->responseSession->code }}</div>@endif
                            @foreach ($log->details ?? [] as $key => $value)
                                <div>{{ Str::headline($key) }}: {{ $value }}</div>
                            @endforeach
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-slate-600">Belum ada catatan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $logs->links() }}
</x-layouts.app>
