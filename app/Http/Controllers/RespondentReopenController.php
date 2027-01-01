<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ResponseSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class RespondentReopenController extends Controller
{
    /**
     * Free the student number for a new submission; the old answers stay stored but stop counting.
     */
    public function store(ResponseSession $responseSession): RedirectResponse
    {
        Gate::authorize('reopenResponses', $responseSession->questionnaire);

        DB::transaction(function () use ($responseSession): void {
            $session = ResponseSession::query()->lockForUpdate()->findOrFail($responseSession->id);
            abort_if($session->active_key === null, 409, 'Pengisian ini tidak bisa dibuka ulang.');

            $session->forceFill(['active_key' => null, 'superseded_at' => now(), 'superseded_by' => auth()->id()])->save();
            AuditLog::record('session.reopened', [], $session->questionnaire, $session);
        });

        return back()->with('status', 'Pengisian dibuka ulang. Responden bisa mengisi lagi lewat tautan yang sama.');
    }
}
