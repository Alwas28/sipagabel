<?php

namespace App\Http\Controllers;

use App\Enums\QuestionnaireStatus;
use App\Models\Questionnaire;
use App\Services\QrCode;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The QR code of the public link, available while the questionnaire is active.
 */
class QuestionnaireQrController extends Controller
{
    /**
     * A page to print and put up in class.
     */
    public function show(Questionnaire $questionnaire): View
    {
        $this->ensureShareable($questionnaire);

        return view('questionnaires.qr', ['questionnaire' => $questionnaire->load('institution')]);
    }

    public function download(Questionnaire $questionnaire): StreamedResponse
    {
        $this->ensureShareable($questionnaire);

        return response()->streamDownload(
            fn () => print QrCode::svg($questionnaire->publicUrl()),
            "qr-{$questionnaire->code}.svg",
            ['Content-Type' => 'image/svg+xml'],
        );
    }

    private function ensureShareable(Questionnaire $questionnaire): void
    {
        Gate::authorize('view', $questionnaire);
        abort_unless($questionnaire->status === QuestionnaireStatus::Active, 404);
    }
}
