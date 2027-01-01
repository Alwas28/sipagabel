<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DecisionConfig;
use App\Models\InstrumentVersion;
use App\Models\Item;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InstrumentController extends Controller
{
    public function index(): View
    {
        return view('admin.instruments.index', [
            'versions' => InstrumentVersion::query()->latest('id')->get(),
            'configs' => DecisionConfig::query()->latest('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'version' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9][A-Za-z0-9.-]*$/', Rule::unique(InstrumentVersion::class)],
        ]);
        $draft = InstrumentVersion::active()->copyAs($validated['version']);

        return redirect()->route('admin.instruments.show', $draft)->with('status', "Draf {$draft->version} dibuat dari versi aktif.");
    }

    public function show(InstrumentVersion $instrument): View
    {
        return view('admin.instruments.show', ['version' => $instrument->load('items')]);
    }

    /**
     * Only the wording changes; modality, order, and rule of each statement are fixed by the specification.
     */
    public function update(Request $request, InstrumentVersion $instrument): RedirectResponse
    {
        abort_unless($instrument->isDraft(), 403);

        $keys = $instrument->items->pluck('item_key');
        $validated = $request->validate(
            [
                'texts' => ['required', 'array:'.$keys->implode(','), 'required_array_keys:'.$keys->implode(',')],
                'texts.*' => ['required', 'string', 'max:500', 'distinct:ignore_case'],
            ],
            [],
            $keys->mapWithKeys(fn (string $key, int $index): array => ["texts.{$key}" => 'pernyataan '.($index + 1)])->all(),
        );

        DB::transaction(fn () => $instrument->items->each(fn (Item $item) => $item->update(['text' => $validated['texts'][$item->item_key]])));

        return back()->with('status', 'Pernyataan tersimpan.');
    }

    public function destroy(InstrumentVersion $instrument): RedirectResponse
    {
        abort_unless($instrument->isDraft(), 403);

        $instrument->delete();

        return redirect()->route('admin.instruments.index')->with('status', "Draf {$instrument->version} dihapus.");
    }

    public function release(InstrumentVersion $instrument): RedirectResponse
    {
        abort_unless($instrument->isDraft(), 403);

        $instrument->release();
        AuditLog::record('instrument.released', ['versi' => $instrument->version]);

        return back()->with('status', "Versi {$instrument->version} dirilis dan dipakai kuesioner yang diaktifkan mulai sekarang.");
    }
}
