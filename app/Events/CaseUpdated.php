<?php

namespace App\Events;

use App\Models\Report;
use App\Models\ReportActivity;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A case's status, assignee or priority changed. The activity is the case
 * log entry recording the change, including who made it.
 *
 * Dispatched only once the change is committed. To push updates to open
 * case pages later, implement ShouldBroadcast here.
 */
class CaseUpdated implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Report $report,
        public ReportActivity $activity,
    ) {}
}
