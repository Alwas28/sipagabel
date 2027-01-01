<?php

namespace App\Http\Controllers;

use App\Enums\ExportFormat;
use App\Models\AuditLog;
use App\Models\LegacyQuestionnaire;
use App\Models\LegacyResponse;
use App\Services\TableDownload;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Read-only data of version 1.0, kept apart from version 2.0.
 */
class ArchiveController extends Controller
{
    private const CATEGORIES = ['Visual', 'Auditori', 'Kinestetik'];

    public function index(Request $request): View
    {
        $filtered = $this->filtered($request);
        $showsIdentity = $request->boolean('identitas');
        $search = $showsIdentity ? $request->string('cari')->trim()->toString() : '';
        $responses = $filtered->clone()
            ->with('questionnaire')
            ->when($search !== '', fn (Builder $query) => $query->whereAny(['name', 'student_number'], 'like', "%{$search}%"))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        if ($showsIdentity) {
            AuditLog::record('archive.identity', ['jumlah' => $responses->count()]);
        }

        return view('archive.index', [
            'responses' => $responses,
            'questionnaires' => LegacyQuestionnaire::query()->withCount('responses')->orderBy('name')->get(),
            'categories' => array_combine(self::CATEGORIES, self::CATEGORIES),
            'totals' => $filtered->clone()->toBase()->selectRaw('category, count(*) as total')->groupBy('category')->pluck('total', 'category'),
            'tieCount' => $filtered->clone()->where('is_tie', true)->count(),
            'showsIdentity' => $showsIdentity,
            'search' => $search,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $request->validate(['format' => ['required', Rule::enum(ExportFormat::class)]]);
        $responses = $this->filtered($request);
        AuditLog::record('archive.exported', ['jumlah' => $responses->count(), 'format' => $request->input('format')]);

        $rows = (function () use ($responses): iterable {
            foreach ($responses->with('questionnaire')->lazyById(500) as $response) {
                yield [
                    $response->id,
                    '1.0',
                    $response->questionnaire->name,
                    ...str_split($response->answers),
                    $response->category,
                    $response->is_tie,
                    $response->fill_order,
                    $response->submitted_at?->timezone(config('sipagabel.timezone'))->toIso8601String(),
                ];
            }
        })();

        return TableDownload::create(
            'sipagabel-1.0-'.now(config('sipagabel.timezone'))->format('Ymd-Hi'),
            ['id', 'versi', 'kuesioner', ...array_map(fn (int $number): string => "j{$number}", range(1, 19)), 'kategori', 'seri', 'pengisian_ke', 'waktu'],
            $rows,
            $request->enum('format', ExportFormat::class),
        );
    }

    /**
     * @return Builder<LegacyResponse>
     */
    private function filtered(Request $request): Builder
    {
        $category = $request->string('kategori')->toString();

        return LegacyResponse::query()
            ->when($request->integer('kuesioner'), fn (Builder $query, int $id) => $query->where('legacy_questionnaire_id', $id))
            ->when(in_array($category, self::CATEGORIES, true), fn (Builder $query) => $query->where('category', $category))
            ->when($request->boolean('pertama'), fn (Builder $query) => $query->where('fill_order', 1));
    }
}
