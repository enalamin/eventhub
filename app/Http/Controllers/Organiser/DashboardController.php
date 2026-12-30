<?php

namespace App\Http\Controllers\Organiser;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $organiser = $request->user();
        $organisation = $organiser->organisation;

        $members = User::query()->where('organisation_id', $organiser->organisation_id ?? 0);

        $stats = [
            'customers' => (clone $members)->customers()->count(),
            'active' => (clone $members)->customers()->where('status', 'active')->count(),
            'suspended' => (clone $members)->customers()->where('status', 'suspended')->count(),
            'new_last_month' => (clone $members)->customers()->where('created_at', '>=', now()->subDays(30))->count(),
        ];

        $recentCustomers = (clone $members)->customers()->latest('created_at')->limit(6)->get();

        // Customers that joined per month over the last six months.
        $monthly = collect(range(5, 0))->map(function (int $monthsAgo) use ($members) {
            $month = now()->subMonths($monthsAgo);

            return [
                'label' => $month->format('M'),
                'count' => (clone $members)->customers()
                    ->whereBetween('created_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
                    ->count(),
            ];
        });

        $maxMonthly = max(1, $monthly->max('count'));

        return view('organiser.dashboard', compact('organisation', 'stats', 'recentCustomers', 'monthly', 'maxMonthly'));
    }
}
