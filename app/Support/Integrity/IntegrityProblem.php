<?php

namespace App\Support\Integrity;

/**
 * One thing an integrity check found wrong. Messages name seals and record
 * numbers only, never report content.
 */
final readonly class IntegrityProblem
{
    public function __construct(
        public string $message,
        public ?int $sequence = null,
        public ?int $reportId = null,
    ) {}
}
