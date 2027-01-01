<?php

namespace App\Http\Controllers;

use App\Models\Questionnaire;
use App\Models\QuestionnaireGroup;
use App\Services\ProfileSummary;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class QuestionnaireReportController extends Controller
{
    /**
     * A printable report with aggregated results only.
     */
    public function __invoke(Questionnaire $questionnaire): View
    {
        Gate::authorize('viewReport', $questionnaire);

        $sessions = fn () => $questionnaire->responseSessions()->getQuery()->clone()->forResearch();

        return view('questionnaires.report', [
            'questionnaire' => $questionnaire->load(['institution', 'instrumentVersion', 'decisionConfig']),
            'summary' => ProfileSummary::of($sessions()),
            'groups' => $questionnaire->groups()->orderBy('name')->get()->map(fn (QuestionnaireGroup $group): array => [
                'name' => $group->name,
                'summary' => ProfileSummary::of($sessions()->where('questionnaire_group_id', $group->id)),
            ]),
        ]);
    }
}
