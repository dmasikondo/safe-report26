<?php

use App\Models\Report;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Notifications')] class extends Component {
    use WithPagination;

    /** Which notifications to list: unread or all. */
    #[Url]
    public string $filter = 'unread';

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    /**
     * The signed-in user's notifications, newest first.
     */
    #[Computed]
    public function notifications(): LengthAwarePaginator
    {
        return Auth::user()->notifications()
            ->reorder()
            ->when($this->filter !== 'all', fn ($query) => $query->whereNull('read_at'))
            ->latest()
            ->paginate(20);
    }

    /**
     * The cases the listed notifications refer to, for their status badges.
     *
     * @return \Illuminate\Support\Collection<string, Report>
     */
    #[Computed]
    public function notificationReports(): \Illuminate\Support\Collection
    {
        return Report::forNotifications($this->notifications->items(), Auth::user());
    }

    #[Computed]
    public function unreadCount(): int
    {
        return Auth::user()->unreadNotifications()->count();
    }

    /**
     * Mark one of the user's own notifications read without opening its case.
     */
    public function markRead(string $notificationId): void
    {
        Auth::user()->notifications()->findOrFail($notificationId)->markAsRead();

        unset($this->notifications, $this->notificationReports, $this->unreadCount);
    }

    public function markAllRead(): void
    {
        Auth::user()->unreadNotifications->markAsRead();

        unset($this->notifications, $this->notificationReports, $this->unreadCount);
    }
}; ?>

<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ __('Notifications') }}</flux:heading>
            <flux:text class="mt-1">
                {{ trans_choice(':count unread notification.|:count unread notifications.', $this->unreadCount, ['count' => $this->unreadCount]) }}
            </flux:text>
        </div>

        <div class="flex items-center gap-2">
            <flux:select wire:model.live="filter" size="sm" class="w-36" :aria-label="__('Show')">
                <flux:select.option value="unread">{{ __('Unread') }}</flux:select.option>
                <flux:select.option value="all">{{ __('All') }}</flux:select.option>
            </flux:select>
            @if ($this->unreadCount > 0)
                <flux:button size="sm" wire:click="markAllRead">{{ __('Mark all as read') }}</flux:button>
            @endif
        </div>
    </div>

    <flux:card>
        @forelse ($this->notifications as $notification)
            <x-staff.notification-row
                wire:key="notification-{{ $notification->id }}"
                :notification="$notification"
                :report="$this->notificationReports[$notification->data['report_uuid'] ?? ''] ?? null"
            >
                @if ($notification->read_at === null)
                    <flux:button size="sm" variant="ghost" wire:click="markRead('{{ $notification->id }}')">{{ __('Mark read') }}</flux:button>
                @endif
            </x-staff.notification-row>
        @empty
            <div class="flex flex-col items-center gap-2 py-8 text-center">
                <flux:icon.check-circle class="size-8 text-zinc-300" />
                <flux:text>{{ $filter === 'all' ? __('You have no notifications yet.') : __("You're all caught up.") }}</flux:text>
            </div>
        @endforelse
    </flux:card>

    <flux:pagination :paginator="$this->notifications" />
</div>
