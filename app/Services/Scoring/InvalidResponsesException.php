<?php

namespace App\Services\Scoring;

use RuntimeException;

/**
 * Rule R19: the input is rejected before any score is computed.
 */
class InvalidResponsesException extends RuntimeException
{
    /**
     * @param  array<string, string>  $errors  Messages keyed by item id.
     */
    public function __construct(public readonly array $errors)
    {
        parent::__construct('R19: jawaban tidak lengkap atau tidak sah.');
    }
}
