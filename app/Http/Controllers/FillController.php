<?php

namespace App\Http\Controllers;

use App\Enums\Cohort;
use App\Enums\ConsentStatus;
use App\Mail\ResultLinkMail;
use App\Models\DecisionConfig;
use App\Models\InstrumentVersion;
use App\Models\Item;
use App\Models\Questionnaire;
use App\Models\ResponseSession;
use App\Services\SubmitResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * The public steps of filling in a questionnaire: consent, identity, statements, review, submit.
 */
class FillController extends Controller
{
    private const ITEMS_PER_PAGE = 3;

    public const SCALE = [1 => 'Sangat tidak sesuai', 2 => 'Tidak sesuai', 3 => 'Sesuai', 4 => 'Sangat sesuai'];

    public static function sessionCookie(Questionnaire $questionnaire): string
    {
        return "pengisian_{$questionnaire->id}";
    }

    public static function trialCookie(Questionnaire $questionnaire): string
    {
        return "uji_{$questionnaire->id}";
    }

    public function show(Request $request, Questionnaire $questionnaire): View
    {
        $session = $this->currentSession($request, $questionnaire);
        $isTrial = $session ? $session->is_test : $this->isTrial($request, $questionnaire);

        if (! $questionnaire->isOpen() && ! $isTrial) {
            return view('fill.closed', ['questionnaire' => $questionnaire]);
        }

        return view('fill.show', [
            'questionnaire' => $questionnaire->load('institution'),
            'session' => $session,
            'isTrial' => $isTrial,
        ]);
    }

    public function start(Request $request, Questionnaire $questionnaire): RedirectResponse
    {
        $isTrial = $this->isTrial($request, $questionnaire);

        if (! $questionnaire->isOpen() && ! $isTrial) {
            return redirect()->route('fill.show', $questionnaire);
        }

        $request->validate(['consent' => ['required', Rule::enum(ConsentStatus::class)]]);
        $this->currentSession($request, $questionnaire)?->delete();

        $session = $questionnaire->responseSessions()->create([
            'instrument_version_id' => $questionnaire->instrument_version_id ?? InstrumentVersion::active()->id,
            'decision_config_id' => $questionnaire->decision_config_id ?? DecisionConfig::active()->id,
            'cohort' => $isTrial ? Cohort::Test : $questionnaire->cohort,
            'is_test' => $isTrial,
            'consent_status' => $request->enum('consent', ConsentStatus::class),
        ]);

        // A trial covers one submission only, so later respondents on this device are not marked as tests.
        Cookie::queue(Cookie::forget(self::trialCookie($questionnaire)));
        Cookie::queue(self::sessionCookie($questionnaire), $session->code, config('sipagabel.draft_hours') * 60);

        return redirect()->route('fill.identity', $questionnaire);
    }

    public function reset(Request $request, Questionnaire $questionnaire): RedirectResponse
    {
        $session = $this->currentSession($request, $questionnaire);

        if ($session?->is_test) {
            Cookie::queue(self::trialCookie($questionnaire), '1', 60);
        }

        $session?->delete();
        Cookie::queue(Cookie::forget(self::sessionCookie($questionnaire)));

        return redirect()->route('fill.show', $questionnaire);
    }

    public function editIdentity(Request $request, Questionnaire $questionnaire): View|RedirectResponse
    {
        if (! $session = $this->fillableSession($request, $questionnaire)) {
            return redirect()->route('fill.show', $questionnaire);
        }

        return view('fill.identity', [
            'questionnaire' => $questionnaire,
            'session' => $session,
            'participant' => $session->participant,
            'groups' => $questionnaire->groups()->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    /**
     * @throws ValidationException
     */
    public function updateIdentity(Request $request, Questionnaire $questionnaire, SubmitResponses $submitResponses): RedirectResponse
    {
        if (! $session = $this->fillableSession($request, $questionnaire)) {
            return redirect()->route('fill.show', $questionnaire);
        }

        $groupRule = ['required', 'integer', Rule::exists('questionnaire_groups', 'id')->where('questionnaire_id', $questionnaire->id)];

        // People who decline the research are not asked who they are.
        $validated = $request->validate($session->consentsToResearch() ? [
            'name' => ['required', 'string', 'max:150'],
            'student_number' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9][A-Za-z0-9 .\/-]*$/'],
            'age' => ['required', 'integer', 'between:10,100'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'questionnaire_group_id' => $groupRule,
        ] : ['questionnaire_group_id' => $groupRule]);

        if (isset($validated['student_number']) && ! $session->is_test && $submitResponses->isDuplicate($questionnaire, $validated['student_number'])) {
            throw ValidationException::withMessages(['student_number' => SubmitResponses::DUPLICATE_MESSAGE]);
        }

        DB::transaction(function () use ($session, $validated): void {
            $session->update(['questionnaire_group_id' => $validated['questionnaire_group_id']]);

            if ($session->consentsToResearch()) {
                $session->participant()->updateOrCreate([], collect($validated)->except('questionnaire_group_id')->all());
            }
        });

        return redirect()->route('fill.statements', [$questionnaire, 1]);
    }

    public function editStatements(Request $request, Questionnaire $questionnaire, int $page): View|RedirectResponse
    {
        if (! $session = $this->fillableSession($request, $questionnaire)) {
            return redirect()->route('fill.show', $questionnaire);
        }

        if (! $session->isIdentified()) {
            return redirect()->route('fill.identity', $questionnaire);
        }

        $pages = $this->pages($session);
        abort_unless($pages->has($page - 1), 404);
        $firstIncomplete = $this->firstIncompletePage($session);

        if ($firstIncomplete !== null && $page > $firstIncomplete) {
            return redirect()->route('fill.statements', [$questionnaire, $firstIncomplete]);
        }

        return view('fill.statements', [
            'questionnaire' => $questionnaire,
            'session' => $session,
            'items' => $pages[$page - 1],
            'page' => $page,
            'pageCount' => $pages->count(),
            'answers' => $session->draft_answers ?? [],
            'scale' => self::SCALE,
            'returnsToReview' => $request->boolean('periksa') && $firstIncomplete === null,
        ]);
    }

    public function updateStatements(Request $request, Questionnaire $questionnaire, int $page): RedirectResponse
    {
        if (! $session = $this->fillableSession($request, $questionnaire)) {
            return redirect()->route('fill.show', $questionnaire);
        }

        $pages = $this->pages($session);
        abort_unless($pages->has($page - 1), 404);
        $goesBack = $request->input('direction') === 'back';
        $keys = $pages[$page - 1]->pluck('item_key');

        $validated = $request->validate(
            $keys->mapWithKeys(fn (string $key): array => ["answers.{$key}" => [$goesBack ? 'nullable' : 'required', 'integer', 'between:1,4']])->all(),
            ['answers.*.required' => 'Pilih satu jawaban untuk pernyataan ini.', 'answers.*' => 'Jawaban harus bernilai 1 sampai 4.'],
        );
        $answers = array_map(intval(...), array_filter($validated['answers'] ?? [], filled(...)));
        $session->update(['draft_answers' => [...($session->draft_answers ?? []), ...$answers]]);

        if ($goesBack) {
            return $page === 1
                ? redirect()->route('fill.identity', $questionnaire)
                : redirect()->route('fill.statements', [$questionnaire, $page - 1]);
        }

        return $page === $pages->count() || ($request->boolean('periksa') && $this->firstIncompletePage($session) === null)
            ? redirect()->route('fill.review', $questionnaire)
            : redirect()->route('fill.statements', [$questionnaire, $page + 1]);
    }

    public function review(Request $request, Questionnaire $questionnaire): View|RedirectResponse
    {
        if (! $session = $this->fillableSession($request, $questionnaire)) {
            return redirect()->route('fill.show', $questionnaire);
        }

        if (! $session->isIdentified()) {
            return redirect()->route('fill.identity', $questionnaire);
        }

        if ($page = $this->firstIncompletePage($session)) {
            return redirect()->route('fill.statements', [$questionnaire, $page]);
        }

        return view('fill.review', [
            'questionnaire' => $questionnaire,
            'session' => $session,
            'pages' => $this->pages($session),
            'answers' => $session->draft_answers,
            'scale' => self::SCALE,
            'isUniform' => count(array_unique($session->draft_answers)) === 1,
        ]);
    }

    /**
     * The session is found by its one-time token, so a repeated request still reaches the stored result.
     */
    public function submit(Request $request, Questionnaire $questionnaire, SubmitResponses $submitResponses): RedirectResponse|JsonResponse
    {
        $request->validate([
            'session_id' => ['required', 'string'],
            'submission_token' => ['required', 'string'],
            'instrument_version' => ['required', 'string'],
            'config_id' => ['required', 'string'],
            'responses' => ['required', 'array'],
        ]);

        $session = $questionnaire->responseSessions()
            ->where('code', $request->string('session_id')->toString())
            ->where('submission_token', $request->string('submission_token')->toString())
            ->firstOrFail();
        $wasSubmitted = $session->isSubmitted();

        if (! $wasSubmitted && ! $questionnaire->isOpen() && ! $session->is_test) {
            return redirect()->route('fill.show', $questionnaire);
        }

        $session = $submitResponses->handle(
            $session,
            $this->normalizeResponses($request->input('responses')),
            $request->string('instrument_version')->toString(),
            $request->string('config_id')->toString(),
        );

        Cookie::queue(Cookie::forget(self::sessionCookie($questionnaire)));

        if (! $wasSubmitted) {
            $this->sendResultLink($session);
        }

        return $request->expectsJson()
            ? response()->json($this->resultPayload($session))
            : redirect()->route('result.show', $session->result_token);
    }

    /**
     * HTML forms send numbers as text; only the exact strings "1" to "4" are converted.
     *
     * @param  array<int|string, mixed>  $responses
     * @return array<int, mixed>
     */
    private function normalizeResponses(array $responses): array
    {
        return array_map(function (mixed $response): mixed {
            if (is_array($response) && in_array($response['value'] ?? null, ['1', '2', '3', '4'], true)) {
                $response['value'] = (int) $response['value'];
            }

            return $response;
        }, array_values($responses));
    }

    /**
     * @return array<string, mixed>
     */
    private function resultPayload(ResponseSession $session): array
    {
        $profile = $session->profile;

        return [
            'score_v' => $profile->score_v,
            'score_a' => $profile->score_a,
            'score_k' => $profile->score_k,
            'H' => $profile->highlighted,
            'terminal_rule' => $profile->terminal_rule->value,
            'uniform_flag' => $profile->uniform_flag,
            'T' => $session->decisionConfig->threshold,
            'D' => $session->decisionConfig->tolerance,
            'trace' => $profile->trace,
            'instrument_version' => $session->instrumentVersion->version,
            'rules_version' => $session->decisionConfig->rules_version,
            'config_id' => $session->decisionConfig->config_key,
            'build_id' => $session->build_id,
        ];
    }

    /**
     * A mail problem must never make a stored submission look like it failed.
     */
    private function sendResultLink(ResponseSession $session): void
    {
        $email = $session->participant?->email;

        if ($email !== null && ! $session->is_test) {
            defer(fn () => rescue(fn () => Mail::to($email)->send(new ResultLinkMail($session))));
        }
    }

    private function isTrial(Request $request, Questionnaire $questionnaire): bool
    {
        return $request->cookie(self::trialCookie($questionnaire)) === '1';
    }

    private function currentSession(Request $request, Questionnaire $questionnaire): ?ResponseSession
    {
        $code = $request->cookie(self::sessionCookie($questionnaire));

        return is_string($code)
            ? $questionnaire->responseSessions()
                ->where('code', $code)
                ->whereNull('submitted_at')
                ->where('created_at', '>=', now()->subHours(config('sipagabel.draft_hours')))
                ->first()
            : null;
    }

    private function fillableSession(Request $request, Questionnaire $questionnaire): ?ResponseSession
    {
        $session = $this->currentSession($request, $questionnaire);

        return $session && ($session->is_test || $questionnaire->isOpen()) ? $session : null;
    }

    /**
     * @return Collection<int, Collection<int, Item>>
     */
    private function pages(ResponseSession $session): Collection
    {
        return $session->instrumentVersion->items->toBase()->chunk(self::ITEMS_PER_PAGE)->map->values()->values();
    }

    private function firstIncompletePage(ResponseSession $session): ?int
    {
        $answers = $session->draft_answers ?? [];
        $index = $this->pages($session)->search(
            fn (Collection $items): bool => $items->contains(fn (Item $item): bool => ! isset($answers[$item->item_key])),
        );

        return $index === false ? null : $index + 1;
    }
}
