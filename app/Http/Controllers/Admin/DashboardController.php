<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $actor = $request->user();

        if ($actor->isSuperAdmin()) {
            return view('admin.dashboard', $this->superAdminDashboard());
        }

        return view('admin.dashboard', $this->adminDashboard($actor));
    }

    /**
     * Platform-wide numbers for the super admin.
     *
     * @return array<string, mixed>
     */
    private function superAdminDashboard(): array
    {
        $stats = [
            'admins' => User::query()->where('role', UserRole::Admin)->count(),
            'organisers' => User::query()->where('role', UserRole::Organiser)->count(),
            'customers' => User::query()->where('role', UserRole::Customer)->count(),
            'organisations' => Organisation::query()->count(),
            'suspended' => User::query()->where('status', 'suspended')->count(),
        ];

        $recent = User::query()
            ->with('organisation:id,name')
            ->latest('created_at')
            ->limit(6)
            ->get();

        $organisations = Organisation::query()
            ->withCount([
                'organisers as organisers_count' => fn ($query) => $query->where('status', 'active'),
                'customers as customers_count',
            ])
            ->orderByDesc('customers_count')
            ->limit(6)
            ->get();

        return [
            'scope' => 'platform',
            'stats' => $stats,
            'recent' => $recent,
            'organisations' => $organisations,
        ];
    }

    /**
     * Organisation-focused numbers for a regular admin.
     *
     * @return array<string, mixed>
     */
    private function adminDashboard(User $actor): array
    {
        $organisation = $actor->organisation;

        $members = User::query()->where('organisation_id', $actor->organisation_id);

        $stats = [
            'organisers' => (clone $members)->where('role', UserRole::Organiser)->count(),
            'customers' => (clone $members)->where('role', UserRole::Customer)->count(),
            'suspended' => (clone $members)->where('status', 'suspended')->count(),
            'new_last_month' => (clone $members)->where('created_at', '>=', now()->subDays(30))->count(),
        ];

        $team = User::query()
            ->where('organisation_id', $actor->organisation_id)
            ->whereIn('role', [UserRole::Admin, UserRole::Organiser])
            ->orderByRaw("case when role = 'admin' then 0 else 1 end")
            ->orderBy('name')
            ->get();

        $recentCustomers = User::query()
            ->where('organisation_id', $actor->organisation_id)
            ->customers()
            ->latest('created_at')
            ->limit(6)
            ->get();

        return [
            'scope' => 'organisation',
            'organisation' => $organisation,
            'stats' => $stats,
            'team' => $team,
            'recentCustomers' => $recentCustomers,
        ];
    }
}
