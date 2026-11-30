<?php

namespace App\Listeners;

use App\Actions\Reports\NotifyCaseAssignment;
use App\Enums\ReportActivityTypeEnum;
use App\Enums\ReportStatusEnum;
use App\Events\CaseUpdated;
use App\Models\User;
use App\Notifications\CaseStatusChangedNotification;

/**
 * Tells the people handling a case when it changes:
 * - a new assignee and their supervisor when the case is assigned;
 * - the assignee and their supervisor when the status moves on.
 * Nobody is told about a change they made themselves.
 */
class SendCaseUpdateNotifications
{
    public function __construct(public NotifyCaseAssignment $notifyCaseAssignment) {}

    public function handle(CaseUpdated $event): void
    {
        match ($event->activity->type) {
            ReportActivityTypeEnum::ASSIGNED => $this->notifyAssignment($event),
            ReportActivityTypeEnum::STATUS_CHANGED => $this->notifyStatusChange($event),
            default => null,
        };
    }

    private function notifyAssignment(CaseUpdated $event): void
    {
        $assignee = $event->activity->to_value ? User::find($event->activity->to_value) : null;

        if ($assignee === null) {
            return;
        }

        $this->notifyCaseAssignment->handle($event->report, $assignee, $event->activity->user);
    }

    /**
     * Moving to Received only means someone opened the case, so it is not announced.
     */
    private function notifyStatusChange(CaseUpdated $event): void
    {
        if ($event->activity->to_value === ReportStatusEnum::RECEIVED->value) {
            return;
        }

        $assignee = $event->report->assignee;

        if ($assignee === null) {
            return;
        }

        $actor = $event->activity->user;
        $notification = new CaseStatusChangedNotification($event->report, $event->activity);

        collect([$assignee, $assignee->supervisor])
            ->filter(fn (?User $recipient): bool => $recipient !== null
                && $recipient->is_active
                && $recipient->isNot($actor))
            ->each(fn (User $recipient) => $recipient->notify($notification));
    }
}
