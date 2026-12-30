<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStaffRequest;
use App\Http\Requests\UpdateStaffRequest;
use App\Models\Organisation;
use App\Models\User;
use App\Services\SessionManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Staff management: admins and organisers (never super admins, never customers).
 *
 * Visibility rules (see User::scopeManageableBy):
 *  - Super admin: every admin and organiser on the platform.
 *  - Admin:       only admins and organisers of their own organisation.
 */
class StaffController extends Controller
{
    public function __construct(private readonly SessionManager $sessions) {}

    public function index(Request $request): View
    {
        $actor = $request->user();

        $staff = User::query()
            ->manageableBy($actor)
            ->with('organisation:id,name,slug')
            ->select('users.*')
            ->selectSub(
                User::query()
                    ->selectRaw('count(*)')
                    ->from('users as organisation_customers')
                    ->whereColumn('organisation_customers.organisation_id', 'users.organisation_id')
                    ->where('organisation_customers.role', UserRole::Customer->value),
                'organisation_customers_count',
            )
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%'.Str::lower(trim($request->string('search'))).'%';

                $query->where(function ($query) use ($term) {
                    $query->whereRaw('lower(name) like ?', [$term])
                        ->orWhereRaw('lower(email) like ?', [$term]);
                });
            })
            ->when(in_array($request->string('role')->toString(), ['admin', 'organiser'], true), function ($query) use ($request) {
                $query->where('role', $request->string('role')->toString());
            })
            ->when(in_array($request->string('status')->toString(), ['active', 'suspended'], true), function ($query) use ($request) {
                $query->where('status', $request->string('status')->toString());
            })
            ->when($request->filled('organisation'), function ($query) use ($request) {
                $query->where('organisation_id', (int) $request->integer('organisation'));
            })
            ->orderByRaw("case role when 'admin' then 0 when 'organiser' then 1 else 2 end")
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $organisations = $actor->isSuperAdmin()
            ? Organisation::query()->orderBy('name')->get(['id', 'name'])
            : collect();

        $baseQuery = User::query()->manageableBy($actor);

        $counts = [
            'all' => (clone $baseQuery)->count(),
            'admins' => (clone $baseQuery)->where('role', UserRole::Admin)->count(),
            'organisers' => (clone $baseQuery)->where('role', UserRole::Organiser)->count(),
            'suspended' => (clone $baseQuery)->where('status', 'suspended')->count(),
        ];

        return view('admin.staff.index', [
            'staff' => $staff,
            'organisations' => $organisations,
            'counts' => $counts,
            'filters' => [
                'search' => $request->string('search')->toString(),
                'role' => $request->string('role')->toString(),
                'status' => $request->string('status')->toString(),
                'organisation' => $request->string('organisation')->toString(),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.staff.create', [
            'organisations' => $this->availableOrganisations($request->user()),
            'actor' => $request->user(),
        ]);
    }

    public function store(StoreStaffRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $actor = $request->user();
        $role = UserRole::from($data['role']);
        $organisationId = $this->resolveOrganisationId($actor, $role, $data['organisation_id'] ?? null);

        $user = new User;
        $user->forceFill([
            'name' => trim($data['name']),
            'email' => Str::lower(trim($data['email'])),
            'phone' => filled($data['phone'] ?? null) ? trim($data['phone']) : null,
            'password' => $data['password'], // hashed by the model cast
            'role' => $role,
            'organisation_id' => $organisationId,
            'email_verified_at' => now(),
        ])->save();

        return redirect()
            ->route('admin.staff.show', $user)
            ->with('status', ucfirst($role->label()).' account created for '.$user->name.'. They can sign in with the email and password you set.');
    }

    public function show(Request $request, User $staff): View
    {
        $this->authorizeManagement($request->user(), $staff);

        $staff->load('organisation');

        $organisationStats = null;

        if ($staff->organisation_id) {
            $organisationStats = [
                'customers' => User::query()->where('organisation_id', $staff->organisation_id)->customers()->count(),
                'organisers' => User::query()->where('organisation_id', $staff->organisation_id)->organisers()->count(),
            ];
        }

        return view('admin.staff.show', compact('staff', 'organisationStats'));
    }

    public function edit(Request $request, User $staff): View
    {
        $this->authorizeManagement($request->user(), $staff);

        $staff->load('organisation');

        return view('admin.staff.edit', [
            'staff' => $staff,
            'organisations' => $this->availableOrganisations($request->user()),
            'actor' => $request->user(),
        ]);
    }

    public function update(UpdateStaffRequest $request, User $staff): RedirectResponse
    {
        $data = $request->validated();
        $actor = $request->user();
        $role = UserRole::from($data['role']);

        if ($role !== $staff->role && $staff->role === UserRole::Organiser && $this->isOnlyOrganiser($staff)) {
            return back()->withInput()->withErrors([
                'role' => $staff->name.' is the only organiser for '.($staff->organisation?->name ?? 'this organisation').'. Promote another organiser first.',
            ]);
        }

        $organisationId = $this->resolveOrganisationId($actor, $role, $data['organisation_id'] ?? null);

        $staff->fill([
            'name' => trim($data['name']),
            'email' => Str::lower(trim($data['email'])),
            'phone' => filled($data['phone'] ?? null) ? trim($data['phone']) : null,
            'role' => $role,
            'organisation_id' => $organisationId,
        ]);

        $staff->save();

        return redirect()
            ->route('admin.staff.show', $staff)
            ->with('status', $staff->name.'’s account has been updated.');
    }

    public function toggleStatus(Request $request, User $staff): RedirectResponse
    {
        $this->authorizeManagement($request->user(), $staff);

        if ($staff->is($request->user())) {
            return back()->with('error', 'You cannot suspend your own account.');
        }

        $staff->forceFill([
            'status' => $staff->isActive() ? 'suspended' : 'active',
        ])->save();

        if (! $staff->isActive()) {
            $this->sessions->terminate($staff);
        }

        return back()->with('status', $staff->isActive()
            ? $staff->name.'’s account has been reactivated.'
            : $staff->name.'’s account has been suspended and signed out.');
    }

    public function destroy(Request $request, User $staff): RedirectResponse
    {
        $this->authorizeManagement($request->user(), $staff);

        if ($staff->is($request->user())) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ($staff->role === UserRole::Organiser && $this->isOnlyOrganiser($staff)) {
            return back()->with('error', $staff->name.' is the only organiser for '.($staff->organisation?->name ?? 'this organisation').'. Reassign an organiser before deleting this account.');
        }

        $name = $staff->name;
        $this->sessions->terminate($staff);
        $staff->delete();

        return redirect()
            ->route('admin.staff.index')
            ->with('status', $name.'’s account has been deleted.');
    }

    /* ---------------------------------------------------------------------
     | Helpers
     | ------------------------------------------------------------------ */

    /**
     * Abort with 403 when the signed in administrator may not manage the target.
     */
    private function authorizeManagement(User $actor, User $target): void
    {
        abort_unless($target->isManageableBy($actor), Response::HTTP_FORBIDDEN);
    }

    /**
     * @return Collection<int, Organisation>
     */
    private function availableOrganisations(User $actor)
    {
        if ($actor->isSuperAdmin()) {
            return Organisation::query()->orderBy('name')->get(['id', 'name']);
        }

        return $actor->organisation ? collect([$actor->organisation]) : collect();
    }

    /**
     * Work out which organisation the account should belong to.
     */
    private function resolveOrganisationId(User $actor, UserRole $role, mixed $requested): ?int
    {
        // Admins only ever manage accounts inside their own organisation.
        if (! $actor->isSuperAdmin()) {
            if ($role !== UserRole::Organiser) {
                return null;
            }

            if ($actor->organisation_id) {
                return $actor->organisation_id;
            }

            throw ValidationException::withMessages([
                'organisation_id' => 'Your admin account is not linked to an organisation yet.',
            ]);
        }

        // Super admins must pick an organisation for organisers.
        if ($role === UserRole::Organiser) {
            $organisationId = (int) $requested;

            if (! $organisationId || ! Organisation::query()->whereKey($organisationId)->exists()) {
                throw ValidationException::withMessages([
                    'organisation_id' => 'Please choose an organisation for the organiser.',
                ]);
            }

            return $organisationId;
        }

        // Admins may optionally be attached to an organisation.
        $organisationId = (int) $requested;

        return $organisationId && Organisation::query()->whereKey($organisationId)->exists()
            ? $organisationId
            : null;
    }

    /**
     * Whether the organiser is the last active one in their organisation.
     */
    private function isOnlyOrganiser(User $staff): bool
    {
        if (! $staff->organisation_id) {
            return false;
        }

        return User::query()
            ->where('organisation_id', $staff->organisation_id)
            ->where('role', UserRole::Organiser)
            ->where('status', 'active')
            ->whereKeyNot($staff->getKey())
            ->doesntExist();
    }
}
