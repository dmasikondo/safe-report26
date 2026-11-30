<?php

use App\Enums\CaseScopeEnum;
use App\Models\Report;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Dashboard')] class extends Component {
    /**
     * Whether new reports are assigned automatically, shown to admins with a
     * link to the setting.
     */
    #[Computed]
    public function autoAssignEnabled(): bool
    {
        return Setting::autoAssignEnabled();
    }

    /**
     * Latest notifications for the signed-in user, unread first.
     *
     * @return \Illuminate\Support\Collection<int, \Illuminate\Notifications\DatabaseNotification>
     */
    #[Computed]
    public function notifications(): \Illuminate\Support\Collection
    {
        return Auth::user()->notifications()
            ->reorder()
            ->orderByRaw('read_at is not null')
            ->latest()
            ->limit(10)
            ->get();
    }

    /**
     * The cases the listed notifications refer to, for their status badges.
     *
     * @return \Illuminate\Support\Collection<string, Report>
     */
    #[Computed]
    public function notificationReports(): \Illuminate\Support\Collection
    {
        return Report::forNotifications($this->notifications, Auth::user());
    }

    public function markAllNotificationsRead(): void
    {
        Auth::user()->unreadNotifications->markAsRead();

        unset($this->notifications);
    }

    /**
     * Headline numbers for the signed-in staff member's caseload. Each links to
     * the reports list filtered to the same cases.
     *
     * @return array<int, array{label: string, value: int, icon: string, url: string}>
     */
    #[Computed]
    public function stats(): array
    {
        $user = Auth::user();

        if (! $user->can('viewAny', Report::class)) {
            return [];
        }

        $visible = fn () => Report::query()->visibleTo($user);
        $list = fn (array $filters = []): string => route('staff.reports.index', $filters);

        $highPriority = ['label' => __('High priority'), 'value' => $visible()->open()->highPriority()->count(), 'icon' => 'flag', 'url' => $list(['status' => 'open', 'priority' => 3])];
        $stale = [
            'label' => CaseScopeEnum::STALE->label(),
            'value' => $visible()->stale()->count(),
            'icon' => 'clock',
            'url' => $list(['status' => 'stale']),
        ];

        if ($user->isAdmin()) {
            return [
                ['label' => __('Open cases'), 'value' => $visible()->open()->count(), 'icon' => 'folder-open', 'url' => $list(['status' => 'open'])],
                ['label' => __('Unassigned'), 'value' => $visible()->open()->unassigned()->count(), 'icon' => 'inbox', 'url' => $list(['status' => 'open', 'assignment' => 'unassigned'])],
                $highPriority,
                $stale,
            ];
        }

        if ($user->isTeamSupervisor()) {
            return [
                ['label' => __('Team open cases'), 'value' => $visible()->open()->count(), 'icon' => 'folder-open', 'url' => $list(['status' => 'open'])],
                ['label' => __('Assigned to me'), 'value' => $visible()->open()->where('assigned_to', $user->id)->count(), 'icon' => 'user', 'url' => $list(['status' => 'open', 'assignment' => 'mine'])],
                $highPriority,
                $stale,
            ];
        }

        return [
            ['label' => __('My open cases'), 'value' => $visible()->open()->count(), 'icon' => 'folder-open', 'url' => $list(['status' => 'open'])],
            $highPriority,
            ['label' => __('Finished'), 'value' => $visible()->closed()->count(), 'icon' => 'check-circle', 'url' => $list(['status' => 'finished'])],
        ];
    }

    /**
     * Most recent open cases visible to the user.
     *
     * @return Collection<int, Report>
     */
    #[Computed]
    public function recentReports(): Collection
    {
        if (! Auth::user()->can('viewAny', Report::class)) {
            return new Collection;
        }

        return Report::query()
            ->visibleTo(Auth::user())
            ->open()
            ->with('assignee')
            ->latest()
            ->limit(5)
            ->get();
    }
}; ?>

<div class="flex h-full w-full flex-1 flex-col gap-6" wire:poll.60s.visible>
    <div>
        <flux:heading size="xl" level="1">{{ __('Welcome, :name', ['name' => auth()->user()->first_name]) }}</flux:heading>
        <flux:text class="mt-1">{{ auth()->user()->roleLabels() ?: __('No role assigned') }}</flux:text>
    </div>

    @can('configureAutoAssignment', App\Models\Report::class)
        <div class="flex flex-wrap items-center gap-2 text-sm">
            <flux:icon.arrow-path-rounded-square variant="mini" class="size-4 text-zinc-400" />
            <span class="text-zinc-600 dark:text-zinc-400">{{ __('Automatic assignment:') }}</span>
            <flux:badge size="sm" :color="$this->autoAssignEnabled ? 'green' : 'zinc'">
                {{ $this->autoAssignEnabled ? __('On') : __('Off') }}
            </flux:badge>
            <span class="text-zinc-400" aria-hidden="true">·</span>
            <flux:link :href="route('case-assignment.edit')" wire:navigate>{{ __('Change') }}</flux:link>
        </div>
    @endcan

    @if ($this->notifications->isNotEmpty())
        <flux:card>
            <div class="mb-2 flex items-center justify-between">
                <flux:heading size="lg">{{ __('Notifications') }}</flux:heading>
                <div class="flex items-center gap-1">
                    @if ($this->notifications->whereNull('read_at')->isNotEmpty())
                        <flux:button size="sm" variant="ghost" wire:click="markAllNotificationsRead">{{ __('Mark all as read') }}</flux:button>
                    @endif
                    <flux:button size="sm" variant="ghost" :href="route('staff.notifications.index')" wire:navigate>{{ __('View all') }}</flux:button>
                </div>
            </div>

            @foreach ($this->notifications as $notification)
                <x-staff.notification-row
                    wire:key="notification-{{ $notification->id }}"
                    :notification="$notification"
                    :report="$this->notificationReports[$notification->data['report_uuid'] ?? ''] ?? null"
                />
            @endforeach
        </flux:card>
    @endif

    @if (empty($this->stats))
        <flux:callout icon="information-circle" variant="secondary">
            <flux:callout.text>
                {{ __('Your account has no case-handling role yet. Ask an administrator to assign one.') }}
            </flux:callout.text>
        </flux:callout>
    @else
        <div @class(['grid gap-5 sm:grid-cols-2', 'lg:grid-cols-4' => count($this->stats) === 4, 'lg:grid-cols-3' => count($this->stats) === 3])>
            @foreach ($this->stats as $stat)
                <a
                    wire:key="stat-{{ $loop->index }}"
                    href="{{ $stat['url'] }}"
                    wire:navigate
                    class="group rounded-xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                >
                    <flux:card class="flex h-full items-center gap-4 transition group-hover:border-zinc-300 group-hover:shadow-sm dark:group-hover:border-zinc-500">
                        <flux:icon :name="$stat['icon']" class="size-8 shrink-0 text-zinc-400" />
                        <div class="min-w-0 flex-1">
                            <flux:text>{{ $stat['label'] }}</flux:text>
                            <flux:heading size="xl">{{ $stat['value'] }}</flux:heading>
                        </div>
                        <flux:icon.chevron-right variant="mini" class="shrink-0 text-zinc-300 transition group-hover:translate-x-0.5 group-hover:text-zinc-500" />
                    </flux:card>
                </a>
            @endforeach
        </div>

        <flux:card>
            <div class="mb-4 flex items-center justify-between">
                <flux:heading size="lg">{{ __('Recent open cases') }}</flux:heading>
                <flux:button size="sm" variant="ghost" :href="route('staff.reports.index', ['status' => 'open'])" wire:navigate>
                    {{ __('View all') }}
                </flux:button>
            </div>

            @forelse ($this->recentReports as $report)
                <a
                    wire:key="recent-{{ $report->id }}"
                    href="{{ route('staff.reports.show', $report) }}"
                    wire:navigate
                    class="flex items-center justify-between gap-4 border-t border-zinc-100 py-3 first:border-t-0 dark:border-zinc-700"
                >
                    <div class="min-w-0">
                        <flux:heading class="truncate">{{ $report->subject }}</flux:heading>
                        <flux:text size="sm">
                            {{ $report->category->label() }} · {{ $report->created_at->diffForHumans() }}
                            · {{ $report->assignee?->full_name ?? __('Unassigned') }}
                        </flux:text>
                    </div>
                    <div class="flex shrink-0 gap-2">
                        <flux:badge size="sm" :color="$report->priorityColor()">{{ $report->priorityLabel() }}</flux:badge>
                        <flux:badge size="sm" :color="$report->status->color()">{{ $report->status->label() }}</flux:badge>
                    </div>
                </a>
            @empty
                <flux:text>{{ __('No open cases.') }}</flux:text>
            @endforelse
        </flux:card>
    @endif
</div>
