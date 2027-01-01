<?php

namespace App\Services;

use App\Models\Questionnaire;
use App\Models\ResponseSession;
use App\Services\Scoring\InvalidResponsesException;
use App\Services\Scoring\PreferenceScorer;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Scores and stores one submission. Either everything is saved or nothing is,
 * and repeating the same submission returns the stored result.
 */
class SubmitResponses
{
    public const DUPLICATE_MESSAGE = 'NIM/NIS ini sudah mengisi kuesioner ini. Hubungi peneliti jika ada kesalahan.';

    public function __construct(private PreferenceScorer $scorer) {}

    /**
     * @param  array<int, mixed>  $responses  Entries of {item_id, value}.
     *
     * @throws ValidationException
     */
    public function handle(ResponseSession $session, array $responses, ?string $instrumentVersion, ?string $configKey): ResponseSession
    {
        try {
            return DB::transaction(function () use ($session, $responses, $instrumentVersion, $configKey): ResponseSession {
                $session = ResponseSession::query()->lockForUpdate()->findOrFail($session->id);

                if ($session->isSubmitted()) {
                    return $session;
                }

                $this->ensureReady($session, $instrumentVersion, $configKey);
                $this->store($session, $responses);

                return $session;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['student_number' => self::DUPLICATE_MESSAGE]);
        } catch (InvalidResponsesException $exception) {
            throw ValidationException::withMessages(
                collect($exception->errors)->mapWithKeys(fn (string $message, string $itemId): array => ["responses.{$itemId}" => "{$this->itemLabel($itemId)}: {$message}"])->all(),
            );
        }
    }

    /**
     * Whether someone already has a live submission for this questionnaire.
     */
    public function isDuplicate(Questionnaire $questionnaire, string $studentNumber): bool
    {
        return ResponseSession::query()->where('active_key', ResponseSession::activeKeyFor($questionnaire, $studentNumber))->exists();
    }

    /**
     * @throws ValidationException
     */
    private function ensureReady(ResponseSession $session, ?string $instrumentVersion, ?string $configKey): void
    {
        if ($instrumentVersion !== $session->instrumentVersion->version || $configKey !== $session->decisionConfig->config_key) {
            throw ValidationException::withMessages(['version' => 'Versi kuesioner tidak cocok. Muat ulang halaman lalu kirim lagi.']);
        }

        if (! $session->isIdentified()) {
            throw ValidationException::withMessages(['identity' => 'Lengkapi identitas terlebih dahulu.']);
        }
    }

    /**
     * @param  array<int, mixed>  $responses
     *
     * @throws InvalidResponsesException
     */
    private function store(ResponseSession $session, array $responses): void
    {
        $version = $session->instrumentVersion;
        $config = $session->decisionConfig;
        $result = $this->scorer->score($version->scoringItems(), $responses, $config->threshold, $config->tolerance);
        $itemIds = $version->items->pluck('id', 'item_key');

        foreach ($result->trace as $entry) {
            $session->responses()->create(['item_id' => $itemIds[$entry['item_id']], 'value' => $entry['value']]);
        }

        $session->profile()->create([
            'score_v' => $result->scores['V'],
            'score_a' => $result->scores['A'],
            'score_k' => $result->scores['K'],
            'terminal_rule' => $result->terminalRule,
            'highlighted' => $result->highlighted,
            'uniform_flag' => $result->isUniform,
            'trace' => $result->trace,
            'computed_at' => now(),
        ]);

        $session->submitted_at = now();
        $session->draft_answers = null;
        $session->active_key = $session->participant && ! $session->is_test
            ? ResponseSession::activeKeyFor($session->questionnaire, $session->participant->student_number)
            : null;
        $session->save();
    }

    private function itemLabel(string $itemId): string
    {
        return preg_match('/^I(\d\d)$/', $itemId, $matches) ? 'Pernyataan '.(int) $matches[1] : 'Jawaban';
    }
}
