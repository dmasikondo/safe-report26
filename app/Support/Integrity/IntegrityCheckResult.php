<?php

namespace App\Support\Integrity;

use App\Models\IntegritySeal;

/**
 * The outcome of checking the whole chain or one report's seals.
 */
final readonly class IntegrityCheckResult
{
    /**
     * @param  list<IntegrityProblem>  $problems
     */
    public function __construct(
        public array $problems,
        public int $sealsChecked,
        public ?IntegritySeal $latestSeal = null,
    ) {}

    public function passed(): bool
    {
        return $this->problems === [];
    }
}
