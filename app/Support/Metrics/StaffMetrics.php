<?php

namespace App\Support\Metrics;

use App\Enums\RoleEnum;
use App\Models\Department;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Numbers about staff accounts for administrators: how many there are, by
 * role, department and status, and how recently they have signed in.
 *
 * Only each person's latest sign-in is stored, so "signed in" means their
 * most recent sign-in falls in the period.
 */
class StaffMetrics
{
    public function __construct(public readonly Period $period) {}

    /**
     * @return array{total: int, active: int, inactive: int}
     */
    public function totals(): array
    {
        $active = User::query()->active()->count();
        $total = User::query()->count();

        return ['total' => $total, 'active' => $active, 'inactive' => $total - $active];
    }

    /**
     * Active staff per role, in the roles' usual order. Someone with two roles counts in both.
     *
     * @return array<int, array{role: RoleEnum, label: string, count: int}>
     */
    public function byRole(): array
    {
        $counts = DB::table('role_user')
            ->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->join('users', 'users.id', '=', 'role_user.user_id')
            ->where('users.is_active', true)
            ->selectRaw('roles.name as role_name, COUNT(DISTINCT role_user.user_id) as aggregate')
            ->groupBy('roles.name')
            ->pluck('aggregate', 'role_name');

        return array_map(fn (RoleEnum $role): array => [
            'role' => $role,
            'label' => $role->label(),
            'count' => (int) ($counts[$role->value] ?? 0),
        ], RoleEnum::cases());
    }

    /**
     * Active staff per department, largest first, with staff who have no
     * department (administrators) last.
     *
     * @return array<int, array{label: string, count: int}>
     */
    public function byDepartment(): array
    {
        $counts = User::query()->active()
            ->selectRaw('department_id, COUNT(*) as aggregate')
            ->groupBy('department_id')
            ->toBase()
            ->pluck('aggregate', 'department_id');

        $names = Department::whereIn('id', $counts->keys()->filter())->pluck('name', 'id');

        return $counts
            ->map(fn ($count, $departmentId): array => [
                'label' => $departmentId ? ($names[$departmentId] ?? __('Removed department')) : __('No department'),
                'count' => (int) $count,
                'has_department' => (bool) $departmentId,
            ])
            ->sortBy([['has_department', 'desc'], ['count', 'desc']])
            ->map(fn (array $row): array => ['label' => $row['label'], 'count' => $row['count']])
            ->values()
            ->all();
    }

    /**
     * @return array{signed_in: int, never_signed_in: int, new_accounts: int, without_supervisor: int}
     */
    public function activity(): array
    {
        return [
            'signed_in' => User::query()->active()->whereBetween('last_login_at', [$this->period->from, $this->period->to])->count(),
            'never_signed_in' => User::query()->active()->whereNull('last_login_at')->count(),
            'new_accounts' => User::query()->whereBetween('created_at', [$this->period->from, $this->period->to])->count(),
            'without_supervisor' => User::query()->withoutActiveSupervisor()->count(),
        ];
    }
}
