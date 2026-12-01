<?php

namespace App\Support\Integrity;

use App\Models\Report;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Date;

/**
 * Keeps the outcome of the latest integrity check, whether it was run by the
 * daily schedule, from the command line or from the Integrity page, so
 * administrators can see when the records were last checked and what was found.
 *
 * @phpstan-type StoredProblem array{message: string, case_reference: ?string, report_uuid: ?string}
 * @phpstan-type StoredCheck array{checked_at: string, checked_by: ?string, files_checked: bool, seals_checked: int, latest_sequence: ?int, latest_hash: ?string, problems: list<StoredProblem>}
 */
class IntegrityCheckHistory
{
    public const SETTING_KEY = 'last_integrity_check';

    /**
     * Save a check's outcome as the latest one. A null user means it ran
     * automatically or from the command line.
     *
     * @return StoredCheck
     */
    public function record(IntegrityCheckResult $result, bool $filesChecked, ?User $checkedBy = null): array
    {
        $references = Report::withTrashed()
            ->whereIn('id', array_filter(array_map(fn (IntegrityProblem $problem): ?int => $problem->reportId, $result->problems)))
            ->get(['id', 'uuid', 'reference'])
            ->keyBy('id');

        $check = [
            'checked_at' => Date::now()->toIso8601String(),
            'checked_by' => $checkedBy?->full_name,
            'files_checked' => $filesChecked,
            'seals_checked' => $result->sealsChecked,
            'latest_sequence' => $result->latestSeal?->sequence,
            'latest_hash' => $result->latestSeal?->hash,
            'problems' => array_map(fn (IntegrityProblem $problem): array => [
                'message' => $problem->message,
                'case_reference' => $references->get($problem->reportId)?->reference,
                'report_uuid' => $references->get($problem->reportId)?->uuid,
            ], $result->problems),
        ];

        Setting::put(self::SETTING_KEY, $check);

        return $check;
    }

    /**
     * @return StoredCheck|null
     */
    public function latest(): ?array
    {
        return Setting::get(self::SETTING_KEY);
    }

    /**
     * One problem as a line of text, prefixed with its case reference.
     *
     * @param  StoredProblem  $problem
     */
    public static function describe(array $problem): string
    {
        return $problem['case_reference'] !== null
            ? "Case {$problem['case_reference']}: {$problem['message']}"
            : $problem['message'];
    }
}
