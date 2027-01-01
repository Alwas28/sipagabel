<?php

namespace App\Http\Controllers;

use App\Enums\Cohort;
use App\Enums\ExportFormat;
use App\Enums\Modality;
use App\Enums\VersionStatus;
use App\Models\AuditLog;
use App\Models\InstrumentVersion;
use App\Models\Questionnaire;
use App\Models\ResponseSession;
use App\Services\TableDownload;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Research data without identity: consenting, current, non-test submissions only.
 */
class ExportController extends Controller
{
    public function index(Request $request): View
    {
        $questionnaires = Questionnaire::query()->visibleTo($request->user())->with('institution')->orderBy('title')->get();

        return view('exports.index', [
            'versions' => $this->versions(),
            'questionnaires' => $questionnaires,
            'counts' => ResponseSession::query()
                ->forResearch()
                ->whereIn('questionnaire_id', $questionnaires->modelKeys())
                ->toBase()
                ->selectRaw('instrument_version_id, cohort, count(*) as total')
                ->groupBy('instrument_version_id', 'cohort')
                ->get(),
        ]);
    }

    /**
     * @throws ValidationException
     */
    public function store(Request $request): StreamedResponse
    {
        $visibleIds = Questionnaire::query()->visibleTo($request->user())->pluck('id');
        $validated = $request->validate([
            'instrument_version_id' => ['required', 'integer', Rule::in($this->versions()->modelKeys())],
            'cohort' => ['required', Rule::enum(Cohort::class)->except(Cohort::Test)],
            'questionnaire_id' => ['nullable', 'integer', Rule::in($visibleIds)],
            'format' => ['required', Rule::enum(ExportFormat::class)],
        ]);

        $version = InstrumentVersion::query()->findOrFail($validated['instrument_version_id']);
        $sessions = ResponseSession::query()
            ->forResearch()
            ->where('instrument_version_id', $version->id)
            ->where('cohort', $validated['cohort'])
            ->whereIn('questionnaire_id', isset($validated['questionnaire_id']) ? [$validated['questionnaire_id']] : $visibleIds)
            ->with(['questionnaire', 'decisionConfig', 'profile', 'responses.item']);
        $count = $sessions->count();

        if ($count === 0) {
            throw ValidationException::withMessages(['cohort' => 'Belum ada data untuk pilihan ini.']);
        }

        AuditLog::record(
            'export.created',
            ['versi' => $version->version, 'data' => $validated['cohort'], 'jumlah' => $count, 'format' => $validated['format']],
            isset($validated['questionnaire_id']) ? Questionnaire::find($validated['questionnaire_id']) : null,
        );

        $itemKeys = $version->items->pluck('item_key');
        $name = sprintf('sipagabel-%s-%s-%s', $version->version, $validated['cohort'], now(config('sipagabel.timezone'))->format('Ymd-Hi'));

        return TableDownload::create($name, $this->header($itemKeys), $this->rows($sessions, $version, $itemKeys), $request->enum('format', ExportFormat::class));
    }

    /**
     * @return Collection<int, InstrumentVersion>
     */
    private function versions(): Collection
    {
        return InstrumentVersion::query()->whereNot('status', VersionStatus::Draft)->latest('released_at')->latest('id')->get();
    }

    /**
     * @param  Collection<int, string>  $itemKeys
     * @return array<int, string>
     */
    private function header(Collection $itemKeys): array
    {
        return [
            'session_code', 'questionnaire_code', 'audience', 'cohort', 'is_test', 'instrument_version', 'rules_version', 'config_id',
            'build_id', 'T', 'D', 'timestamp', ...$itemKeys, 'score_V', 'score_A', 'score_K', 'H', 'terminal_rule', 'uniform_flag',
        ];
    }

    /**
     * @param  Builder<ResponseSession>  $sessions
     * @param  Collection<int, string>  $itemKeys
     * @return iterable<array<int, scalar|null>>
     */
    private function rows(Builder $sessions, InstrumentVersion $version, Collection $itemKeys): iterable
    {
        foreach ($sessions->lazyById(500) as $session) {
            $values = $session->responses->mapWithKeys(fn ($response): array => [$response->item->item_key => $response->value]);

            yield [
                $session->code,
                $session->questionnaire->code,
                $session->questionnaire->audience->value,
                $session->cohort->value,
                $session->is_test,
                $version->version,
                $session->decisionConfig->rules_version,
                $session->decisionConfig->config_key,
                $session->build_id,
                $session->decisionConfig->threshold,
                $session->decisionConfig->tolerance,
                $session->submitted_at->timezone(config('sipagabel.timezone'))->toIso8601String(),
                ...$itemKeys->map(fn (string $key): int => $values[$key]),
                ...array_map($session->profile->score(...), Modality::cases()),
                $session->profile->highlighted,
                $session->profile->terminal_rule->value,
                $session->profile->uniform_flag,
            ];
        }
    }
}
