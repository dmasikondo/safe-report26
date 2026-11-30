<?php

namespace App\Support\Metrics;

/**
 * Which way is good for a metric, and whether one value is better or worse
 * than another it is compared with (an average, or the previous period).
 */
final class MetricDirection
{
    public const BETTER = 'better';

    public const WORSE = 'worse';

    public const NEUTRAL = 'neutral';

    /** Metrics where a higher number is good. */
    private const HIGHER_IS_BETTER = ['finished', 'finish_rate', 'resolution_rate', 'signed_in'];

    /** Metrics where a lower number is good. */
    private const LOWER_IS_BETTER = ['high', 'stale', 'open_per_investigator', 'days_to_resolve', 'days_to_pick_up', 'never_signed_in', 'without_supervisor'];

    /**
     * @return self::BETTER|self::WORSE|self::NEUTRAL
     */
    public static function compare(string $metric, int|float|null $value, int|float|null $reference): string
    {
        if ($value === null || $reference === null || (float) $value === (float) $reference) {
            return self::NEUTRAL;
        }

        if (in_array($metric, self::HIGHER_IS_BETTER, true)) {
            return $value > $reference ? self::BETTER : self::WORSE;
        }

        if (in_array($metric, self::LOWER_IS_BETTER, true)) {
            return $value < $reference ? self::BETTER : self::WORSE;
        }

        return self::NEUTRAL;
    }

    /**
     * A number for display: whole numbers without decimals, others to one place.
     */
    public static function format(int|float|null $value): string
    {
        if ($value === null) {
            return '—';
        }

        return rtrim(rtrim(number_format((float) $value, 1), '0'), '.');
    }
}
