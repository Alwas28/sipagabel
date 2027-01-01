<?php

namespace App\Http\Controllers;

use App\Enums\Cohort;
use App\Enums\Permission;
use App\Enums\QuestionnaireStatus;
use App\Enums\VersionStatus;
use App\Models\InstrumentVersion;
use App\Models\Questionnaire;
use App\Models\ResponseSession;
use App\Models\User;
use App\Services\ProfileSummary;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('dashboard', [
            'pendingUserCount' => $user->can('viewAny', User::class) ? User::query()->pendingApproval()->count() : null,
            'research' => $user->hasPermission(Permission::ManageQuestionnaires) || $user->hasPermission(Permission::ViewRespondents)
                ? $this->research($request, $user)
                : null,
        ]);
    }

    /**
     * Results of different instrument versions or cohorts are never added together.
     *
     * @return array<string, mixed>
     */
    private function research(Request $request, User $user): array
    {
        $questionnaires = $user->hasPermission(Permission::ViewRespondents)
            ? Questionnaire::query()->visibleTo($user)
            : Questionnaire::query()->managedBy($user);
        $versions = $this->versions();
        $version = $versions->find($request->integer('versi')) ?? InstrumentVersion::active();
        $cohort = $request->input('data') === Cohort::Main->value ? Cohort::Main : Cohort::Pilot;
        $sessions = fn () => ResponseSession::query()->counted()->whereIn('questionnaire_id', $questionnaires->clone()->select('id'));

        return [
            'activeCount' => $questionnaires->clone()->where('status', QuestionnaireStatus::Active)->count(),
            'submissionCount' => $sessions()->count(),
            'weekCount' => $sessions()->where('submitted_at', '>=', now()->subDays(7))->count(),
            'versions' => $versions,
            'version' => $version,
            'cohort' => $cohort,
            'summary' => ProfileSummary::of($sessions()->forResearch()->where('instrument_version_id', $version->id)->where('cohort', $cohort)),
        ];
    }

    /**
     * @return Collection<int, InstrumentVersion>
     */
    private function versions(): Collection
    {
        return InstrumentVersion::query()->whereNot('status', VersionStatus::Draft)->latest('id')->get();
    }
}
