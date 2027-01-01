<?php

namespace App\Http\Controllers;

use App\Models\Questionnaire;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Gate;

class QuestionnaireTrialController extends Controller
{
    /**
     * Let the next submission from this browser be a test, even while the questionnaire is a draft.
     */
    public function store(Questionnaire $questionnaire): RedirectResponse
    {
        Gate::authorize('update', $questionnaire);

        Cookie::queue(FillController::trialCookie($questionnaire), '1', 60);
        Cookie::queue(Cookie::forget(FillController::sessionCookie($questionnaire)));

        return redirect()->route('fill.show', $questionnaire);
    }
}
