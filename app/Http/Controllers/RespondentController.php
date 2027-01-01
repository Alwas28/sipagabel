<?php

namespace App\Http\Controllers;

use App\Enums\Cohort;
use App\Enums\TerminalRule;
use App\Models\AuditLog;
use App\Models\Questionnaire;
use App\Models\ResponseSession;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RespondentController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $questionnaires = Questionnaire::query()->visibleTo($user)->with('institution')->orderBy('title')->orderBy('id')->get();
        $questionnaire = $request->filled('kuesioner') ? $questionnaires->find($request->integer('kuesioner')) : null;
        abort_if($request->filled('kuesioner') && ! $questionnaire, 404);

        $canViewIdentity = $questionnaire !== null && $user->can('viewIdentity', $questionnaire);
        $showsIdentity = $request->boolean('identitas');
        abort_if($showsIdentity && ! $canViewIdentity, 403);

        $search = $showsIdentity ? $request->string('cari')->trim()->toString() : '';
        $cohort = $request->enum('data', Cohort::class);
        $groupId = $questionnaire ? $request->integer('kelas') : 0;
        $rule = $request->enum('profil', TerminalRule::class);

        $sessions = ResponseSession::query()
            ->submitted()
            ->whereIn('questionnaire_id', $questionnaire ? [$questionnaire->id] : $questionnaires->modelKeys())
            ->with(['questionnaire', 'group', 'profile', ...($showsIdentity ? ['participant'] : [])])
            ->when($cohort, fn (Builder $query) => $query->where('cohort', $cohort), fn (Builder $query) => $query->where('is_test', false))
            ->when($groupId, fn (Builder $query) => $query->where('questionnaire_group_id', $groupId))
            ->when($rule, fn (Builder $query) => $query->whereRelation('profile', 'terminal_rule', $rule))
            ->when($search !== '', fn (Builder $query) => $query->whereHas('participant', fn (Builder $query) => $query
                ->whereAny(['name', 'student_number'], 'like', "%{$search}%")))
            ->latest('submitted_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        if ($showsIdentity) {
            AuditLog::record('identity.viewed', ['jumlah' => $sessions->count()], $questionnaire);
        }

        return view('respondents.index', [
            'sessions' => $sessions,
            'questionnaires' => $questionnaires,
            'questionnaire' => $questionnaire,
            'groups' => $questionnaire?->groups()->orderBy('name')->pluck('name', 'id'),
            'cohort' => $cohort,
            'groupId' => $groupId,
            'rule' => $rule,
            'canViewIdentity' => $canViewIdentity,
            'showsIdentity' => $showsIdentity,
            'search' => $search,
        ]);
    }

    public function show(Request $request, ResponseSession $responseSession): View
    {
        Gate::authorize('viewRespondents', $responseSession->questionnaire);
        abort_unless($responseSession->isSubmitted(), 404);

        $showsIdentity = $request->boolean('identitas');

        if ($showsIdentity) {
            Gate::authorize('viewIdentity', $responseSession->questionnaire);
            AuditLog::record('identity.viewed', ['jumlah' => 1], $responseSession->questionnaire, $responseSession);
        }

        $responseSession->load(['questionnaire.institution', 'group', 'profile', 'instrumentVersion.items', 'decisionConfig']);
        $responseSession->profile->setRelation('responseSession', $responseSession);

        return view('respondents.show', [
            'session' => $responseSession,
            'profile' => $responseSession->profile,
            'participant' => $showsIdentity ? $responseSession->participant : null,
            'showsIdentity' => $showsIdentity,
            'scale' => FillController::SCALE,
        ]);
    }
}
