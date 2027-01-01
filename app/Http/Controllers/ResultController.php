<?php

namespace App\Http\Controllers;

use App\Models\ResponseSession;
use Illuminate\Http\Response;

class ResultController extends Controller
{
    /**
     * Anyone with the private link can see the result, which never includes the respondent's identity.
     */
    public function __invoke(string $token): Response
    {
        $session = ResponseSession::query()
            ->submitted()
            ->where('result_token', $token)
            ->with(['profile', 'questionnaire.institution', 'instrumentVersion.items', 'decisionConfig'])
            ->firstOrFail();
        $session->profile->setRelation('responseSession', $session);

        return response()
            ->view('fill.result', ['session' => $session, 'profile' => $session->profile, 'scale' => FillController::SCALE])
            ->header('X-Robots-Tag', 'noindex')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('Cache-Control', 'private, no-store');
    }
}
