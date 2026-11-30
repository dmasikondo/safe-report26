<?php

namespace App\Enums;

use App\Models\Department;
use App\Models\Report;

/**
 * A field case metrics can be broken down by, with how its values are
 * labelled and which reports-list filter shows the matching cases.
 */
enum MetricDimensionEnum: string
{
    case CATEGORY = 'category';
    case STATUS = 'status';
    case PRIORITY = 'priority';
    case DEPARTMENT = 'department';

    public function label(): string
    {
        return match ($this) {
            self::CATEGORY => __('Category'),
            self::STATUS => __('Current status'),
            self::PRIORITY => __('Priority'),
            self::DEPARTMENT => __('Department'),
        };
    }

    public function column(): string
    {
        return match ($this) {
            self::CATEGORY => 'reports.category',
            self::STATUS => 'reports.status',
            self::PRIORITY => 'reports.priority',
            self::DEPARTMENT => 'reports.department_id',
        };
    }

    /**
     * Display labels for the given stored values, keyed by value.
     *
     * @param  array<int, string|int|null>  $values
     * @return array<string, string>
     */
    public function labelsFor(array $values): array
    {
        $departmentNames = $this === self::DEPARTMENT
            ? Department::whereIn('id', array_filter($values))->pluck('name', 'id')
            : collect();

        $labels = [];

        foreach ($values as $value) {
            $labels[(string) $value] = match ($this) {
                self::CATEGORY => ReportCategoryEnum::tryFrom((string) $value)?->label() ?? __('Unknown'),
                self::STATUS => ReportStatusEnum::tryFrom((string) $value)?->label() ?? __('Unknown'),
                self::PRIORITY => Report::labelForPriority((int) $value),
                self::DEPARTMENT => $value === null || $value === '' ? __('Not specified') : ($departmentNames[$value] ?? __('Removed department')),
            };
        }

        return $labels;
    }

    /**
     * The order values are shown in: workflow order for statuses, highest
     * first for priorities, otherwise largest count first (null).
     *
     * @return array<int, string>|null
     */
    public function fixedOrder(): ?array
    {
        return match ($this) {
            self::STATUS => array_map(fn (ReportStatusEnum $status): string => $status->value, ReportStatusEnum::cases()),
            self::PRIORITY => array_map('strval', array_reverse(Report::PRIORITIES)),
            default => null,
        };
    }

    /**
     * Reports-list filters that show cases with this value, or null when the
     * list cannot filter by it (e.g. no department given).
     *
     * @return array<string, string>|null
     */
    public function listFilter(string|int|null $value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        return [$this->value => (string) $value];
    }
}
