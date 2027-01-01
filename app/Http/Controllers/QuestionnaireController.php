<?php

namespace App\Http\Controllers;

use App\Enums\QuestionnaireStatus;
use App\Http\Requests\SaveQuestionnaireRequest;
use App\Models\AuditLog;
use App\Models\Institution;
use App\Models\InstrumentVersion;
use App\Models\Questionnaire;
use App\Services\ProfileSummary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class QuestionnaireController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Questionnaire::class);

        $status = $request->enum('status', QuestionnaireStatus::class);

        return view('questionnaires.index', [
            'questionnaires' => Questionnaire::query()
                ->managedBy($request->user())
                ->when($status, fn ($query) => $query->where('status', $status))
                ->with(['institution', 'owner'])
                ->withCount(['responseSessions as responses_count' => fn ($query) => $query->counted()])
                ->latest()
                ->latest('id')
                ->paginate(15)
                ->withQueryString(),
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Questionnaire::class);

        return $this->form(new Questionnaire);
    }

    public function store(SaveQuestionnaireRequest $request): RedirectResponse
    {
        $questionnaire = new Questionnaire;
        $questionnaire->owner_id = $request->user()->id;
        $request->saveTo($questionnaire);

        return redirect()->route('questionnaires.show', $questionnaire)->with('status', 'Kuesioner tersimpan sebagai draf. Coba dulu, lalu aktifkan.');
    }

    public function show(Questionnaire $questionnaire): View
    {
        Gate::authorize('view', $questionnaire);

        $sessions = $questionnaire->responseSessions();

        return view('questionnaires.show', [
            'questionnaire' => $questionnaire->load(['institution', 'owner', 'members', 'instrumentVersion', 'decisionConfig']),
            'groups' => $questionnaire->groups()->withCount(['responseSessions as responses_count' => fn ($query) => $query->counted()])->orderBy('name')->get(),
            'summary' => ProfileSummary::of($sessions->getQuery()->clone()->counted()),
            'testCount' => $questionnaire->responseSessions()->submitted()->where('is_test', true)->count(),
            'declinedCount' => $questionnaire->responseSessions()->counted()->where('consent_status', 'declined')->count(),
        ]);
    }

    public function edit(Questionnaire $questionnaire): View
    {
        Gate::authorize('update', $questionnaire);

        return $this->form($questionnaire);
    }

    public function update(SaveQuestionnaireRequest $request, Questionnaire $questionnaire): RedirectResponse
    {
        $request->saveTo($questionnaire);

        return redirect()->route('questionnaires.show', $questionnaire)->with('status', 'Kuesioner berhasil diperbarui.');
    }

    public function destroy(Questionnaire $questionnaire): RedirectResponse
    {
        Gate::authorize('delete', $questionnaire);

        // Sessions go first because their groups cannot be removed while they are in use.
        DB::transaction(function () use ($questionnaire): void {
            $questionnaire->responseSessions()->delete();
            $questionnaire->delete();
            AuditLog::record('questionnaire.deleted', ['kode' => $questionnaire->code]);
        });

        return redirect()->route('questionnaires.index')->with('status', 'Kuesioner dihapus.');
    }

    private function form(Questionnaire $questionnaire): View
    {
        return view('questionnaires.form', [
            'questionnaire' => $questionnaire,
            'institutions' => Institution::query()->orderBy('name')->get(),
            'groupNames' => $questionnaire->exists ? $questionnaire->groups()->orderBy('name')->pluck('name')->implode("\n") : '',
            'isLocked' => $questionnaire->exists && $questionnaire->hasSubmissions(),
            'acceptsMainData' => ($questionnaire->instrumentVersion ?? InstrumentVersion::active())->acceptsMainData(),
        ]);
    }
}
