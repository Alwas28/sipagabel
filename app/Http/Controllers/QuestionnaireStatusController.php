<?php

namespace App\Http\Controllers;

use App\Enums\Audience;
use App\Enums\Cohort;
use App\Enums\QuestionnaireStatus;
use App\Models\AuditLog;
use App\Models\DecisionConfig;
use App\Models\InstrumentVersion;
use App\Models\Questionnaire;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class QuestionnaireStatusController extends Controller
{
    public function update(Request $request, Questionnaire $questionnaire): RedirectResponse
    {
        Gate::authorize('changeStatus', $questionnaire);

        $request->validate([
            'status' => ['required', Rule::enum(QuestionnaireStatus::class)->only($questionnaire->status->nextStatuses())],
        ]);
        $status = $request->enum('status', QuestionnaireStatus::class);

        if ($status === QuestionnaireStatus::Active) {
            $this->prepareActivation($questionnaire);
        }

        $questionnaire->status = $status;
        $questionnaire->closed_at = $status === QuestionnaireStatus::Active ? null : ($questionnaire->closed_at ?? now());
        $questionnaire->save();
        AuditLog::record('questionnaire.status', ['status' => $status->label()], $questionnaire);

        return back()->with('status', "Status kuesioner sekarang: {$status->label()}.");
    }

    /**
     * Check the requirements and lock the instrument version and decision parameters.
     *
     * @throws ValidationException
     */
    private function prepareActivation(Questionnaire $questionnaire): void
    {
        $version = $questionnaire->instrumentVersion ?? InstrumentVersion::active();

        $problem = match (true) {
            $questionnaire->groups()->doesntExist() => 'Tambahkan minimal satu kelas/angkatan dulu.',
            $questionnaire->audience === Audience::Student && blank($questionnaire->permission_note) => 'Isi keterangan izin sekolah/orang tua dulu karena respondennya siswa.',
            $questionnaire->cohort === Cohort::Main && ! $version->acceptsMainData() => 'Data utama belum dibuka admin untuk versi instrumen ini.',
            default => null,
        };

        if ($problem !== null) {
            throw ValidationException::withMessages(['status' => $problem]);
        }

        $questionnaire->instrument_version_id ??= $version->id;
        $questionnaire->decision_config_id ??= DecisionConfig::active()->id;
        $questionnaire->activated_at ??= now();
    }
}
