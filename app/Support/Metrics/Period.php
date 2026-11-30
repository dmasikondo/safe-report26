<?php

namespace App\Support\Metrics;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Date;
use Throwable;

/**
 * A date range for metrics: a named preset (this month, last week…) or a
 * custom from–to range, with the previous period to compare against and the
 * buckets (days, weeks or months) a trend chart is drawn in.
 */
final class Period
{
    public const PRESETS = ['this_week', 'last_week', 'this_month', 'last_month', 'last_90_days', 'this_year', 'last_year', 'custom'];

    public const DEFAULT_PRESET = 'this_month';

    /** Longest custom range, so a typo cannot ask for centuries of buckets. */
    private const MAX_YEARS = 5;

    private function __construct(
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $to,
        public readonly string $preset,
    ) {}

    /**
     * Build a period from the page's preset and date inputs. Unknown presets
     * and unreadable custom dates fall back to this month; a custom range
     * entered back to front is swapped.
     */
    public static function fromInput(string $preset, ?string $from = null, ?string $to = null): self
    {
        if ($preset === 'custom') {
            return self::fromDates($from, $to) ?? self::preset(self::DEFAULT_PRESET);
        }

        return self::preset(in_array($preset, self::PRESETS, true) ? $preset : self::DEFAULT_PRESET);
    }

    public static function preset(string $preset): self
    {
        $now = CarbonImmutable::instance(Date::now());

        [$from, $to] = match ($preset) {
            'this_week' => [$now->startOfWeek(), $now->endOfWeek()],
            'last_week' => [$now->subWeek()->startOfWeek(), $now->subWeek()->endOfWeek()],
            'last_month' => [$now->subMonthNoOverflow()->startOfMonth(), $now->subMonthNoOverflow()->endOfMonth()],
            'last_90_days' => [$now->subDays(89)->startOfDay(), $now->endOfDay()],
            'this_year' => [$now->startOfYear(), $now->endOfYear()],
            'last_year' => [$now->subYear()->startOfYear(), $now->subYear()->endOfYear()],
            default => [$now->startOfMonth(), $now->endOfMonth()],
        };

        return new self($from, $to, in_array($preset, self::PRESETS, true) && $preset !== 'custom' ? $preset : self::DEFAULT_PRESET);
    }

    public static function between(CarbonInterface $from, CarbonInterface $to): self
    {
        [$from, $to] = $from->greaterThan($to) ? [$to, $from] : [$from, $to];

        $from = CarbonImmutable::instance($from)->startOfDay();
        $to = CarbonImmutable::instance($to)->endOfDay();

        if ($from->lessThan($to->subYears(self::MAX_YEARS))) {
            $from = $to->subYears(self::MAX_YEARS)->addDay()->startOfDay();
        }

        return new self($from, $to, 'custom');
    }

    /**
     * A custom range from two Y-m-d dates, or null when either is missing or unreadable.
     */
    public static function fromDates(?string $from, ?string $to): ?self
    {
        try {
            $start = CarbonImmutable::createFromFormat('!Y-m-d', (string) $from);
            $end = CarbonImmutable::createFromFormat('!Y-m-d', (string) $to);
        } catch (Throwable) {
            return null;
        }

        return $start && $end ? self::between($start, $end) : null;
    }

    /**
     * The period just before this one: the previous week, month or year for
     * calendar presets, otherwise the same number of days immediately before.
     */
    public function previous(): self
    {
        return match ($this->preset) {
            'this_week', 'last_week' => new self($this->from->subWeek(), $this->from->subWeek()->endOfWeek(), 'custom'),
            'this_month', 'last_month' => new self($this->from->subMonthNoOverflow()->startOfMonth(), $this->from->subMonthNoOverflow()->endOfMonth(), 'custom'),
            'this_year', 'last_year' => new self($this->from->subYear()->startOfYear(), $this->from->subYear()->endOfYear(), 'custom'),
            default => new self($this->from->subDays($this->days()), $this->from->subDay()->endOfDay(), 'custom'),
        };
    }

    public function days(): int
    {
        return (int) $this->from->startOfDay()->diffInDays($this->to->startOfDay()) + 1;
    }

    /**
     * @return 'day'|'week'|'month'
     */
    public function granularity(): string
    {
        return match (true) {
            $this->days() <= 31 => 'day',
            $this->days() <= 182 => 'week',
            default => 'month',
        };
    }

    /**
     * The trend chart's buckets in order, keyed by bucket key.
     *
     * @return array<string, string> bucket key => label
     */
    public function buckets(): array
    {
        $buckets = [];
        $cursor = $this->bucketStart($this->from);

        while ($cursor->lessThanOrEqualTo($this->to)) {
            $buckets[$cursor->format('Y-m-d')] = $this->bucketLabel($cursor);
            $cursor = match ($this->granularity()) {
                'day' => $cursor->addDay(),
                'week' => $cursor->addWeek(),
                'month' => $cursor->addMonthNoOverflow(),
            };
        }

        return $buckets;
    }

    /**
     * The key of the bucket a moment falls in.
     */
    public function bucketFor(CarbonInterface $moment): string
    {
        return $this->bucketStart(CarbonImmutable::instance($moment))->format('Y-m-d');
    }

    public function contains(CarbonInterface $moment): bool
    {
        return $moment->betweenIncluded($this->from, $this->to);
    }

    /**
     * The range as text, e.g. "1 – 30 Nov 2026".
     */
    public function label(): string
    {
        if ($this->from->isSameDay($this->to)) {
            return $this->from->format('j M Y');
        }

        $fromFormat = match (true) {
            $this->from->year !== $this->to->year => 'j M Y',
            $this->from->month !== $this->to->month => 'j M',
            default => 'j',
        };

        return $this->from->format($fromFormat).' – '.$this->to->format('j M Y');
    }

    public static function presetLabel(string $preset): string
    {
        return match ($preset) {
            'this_week' => __('This week'),
            'last_week' => __('Last week'),
            'this_month' => __('This month'),
            'last_month' => __('Last month'),
            'last_90_days' => __('Last 90 days'),
            'this_year' => __('This year'),
            'last_year' => __('Last year'),
            default => __('Custom range'),
        };
    }

    /**
     * Query parameters that recreate this period on the metrics page.
     *
     * @return array{period: string, from?: string, to?: string}
     */
    public function queryParams(): array
    {
        return $this->preset === 'custom'
            ? ['period' => 'custom', ...$this->rangeParams()]
            : ['period' => $this->preset];
    }

    /**
     * The from/to dates, as the reports list's "received between" filter.
     *
     * @return array{from: string, to: string}
     */
    public function rangeParams(): array
    {
        return ['from' => $this->from->format('Y-m-d'), 'to' => $this->to->format('Y-m-d')];
    }

    private function bucketStart(CarbonImmutable $moment): CarbonImmutable
    {
        return match ($this->granularity()) {
            'day' => $moment->startOfDay(),
            'week' => $moment->startOfWeek(),
            'month' => $moment->startOfMonth(),
        };
    }

    private function bucketLabel(CarbonImmutable $start): string
    {
        return match ($this->granularity()) {
            'day' => $start->format('j M'),
            'week' => $start->format('j M'),
            'month' => $start->format($this->from->year === $this->to->year ? 'M' : 'M Y'),
        };
    }
}
