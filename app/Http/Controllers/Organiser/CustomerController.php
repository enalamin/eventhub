<?php

namespace App\Http\Controllers\Organiser;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SessionManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * The organiser's customer list. Every query is anchored to the organiser's
 * own organisation, so an organiser can never see another organisation's
 * customers.
 */
class CustomerController extends Controller
{
    public function __construct(private readonly SessionManager $sessions) {}

    public function index(Request $request): View
    {
        $organiser = $request->user();
        $organisation = $organiser->organisation;

        $customers = $this->customersFor($organiser)
            ->when($request->filled('search'), function (Builder $query) use ($request) {
                $term = '%'.Str::lower(trim($request->string('search'))).'%';

                $query->where(function (Builder $query) use ($term) {
                    $query->whereRaw('lower(name) like ?', [$term])
                        ->orWhereRaw('lower(email) like ?', [$term])
                        ->orWhereRaw('lower(coalesce(phone, \'\')) like ?', [$term]);
                });
            })
            ->when(in_array($request->string('status')->toString(), ['active', 'suspended'], true), function (Builder $query) use ($request) {
                $query->where('status', $request->string('status')->toString());
            })
            ->when(in_array($request->string('sort')->toString(), ['name', 'newest', 'oldest'], true), function (Builder $query) use ($request) {
                match ($request->string('sort')->toString()) {
                    'name' => $query->orderBy('name'),
                    'oldest' => $query->orderBy('created_at'),
                    default => $query->orderByDesc('created_at'),
                };
            }, function (Builder $query) {
                $query->orderByDesc('created_at');
            })
            ->paginate(12)
            ->withQueryString();

        $all = $this->customersFor($organiser);

        $stats = [
            'total' => (clone $all)->count(),
            'active' => (clone $all)->where('status', 'active')->count(),
            'suspended' => (clone $all)->where('status', 'suspended')->count(),
            'new_last_month' => (clone $all)->where('created_at', '>=', now()->subDays(30))->count(),
        ];

        return view('organiser.customers.index', [
            'organisation' => $organisation,
            'customers' => $customers,
            'stats' => $stats,
            'filters' => [
                'search' => $request->string('search')->toString(),
                'status' => $request->string('status')->toString(),
                'sort' => $request->string('sort')->toString() ?: 'newest',
            ],
        ]);
    }

    public function show(Request $request, int $customer): View
    {
        $organiser = $request->user();

        $customer = $this->customersFor($organiser)->whereKey($customer)->firstOrFail();

        return view('organiser.customers.show', [
            'organisation' => $organiser->organisation,
            'customer' => $customer,
        ]);
    }

    /**
     * Suspend or reactivate a customer of the organiser's own organisation.
     */
    public function toggleStatus(Request $request, int $customer): RedirectResponse
    {
        $organiser = $request->user();

        $customer = $this->customersFor($organiser)->whereKey($customer)->firstOrFail();

        $customer->forceFill([
            'status' => $customer->isActive() ? 'suspended' : 'active',
        ])->save();

        if (! $customer->isActive()) {
            $this->sessions->terminate($customer);
        }

        return back()->with('status', $customer->isActive()
            ? $customer->name.'’s account has been reactivated.'
            : $customer->name.'’s account has been suspended.');
    }

    /**
     * Customers that belong to the organiser's organisation.
     *
     * @return Builder<User>
     */
    private function customersFor(User $organiser): Builder
    {
        return User::query()
            ->customers()
            ->where('organisation_id', $organiser->organisation_id ?? 0);
    }
}
