<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Public self-service sign up. It always creates a customer account; staff
 * accounts (admin / organiser) are created by an administrator instead.
 */
class RegisterController extends Controller
{
    /**
     * Show the sign up page.
     */
    public function create(): View
    {
        $organisations = Organisation::query()
            ->orderBy('name')
            ->get(['id', 'name', 'industry']);

        return view('auth.register', compact('organisations'));
    }

    /**
     * Create a new customer account and sign them in.
     */
    public function store(Request $request): RedirectResponse
    {
        $joiningNewOrganisation = $request->input('organisation_id') === 'new';

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'organisation_id' => ['required'],
        ];

        if ($joiningNewOrganisation) {
            $rules['organisation_id'] = ['required', 'in:new'];
            $rules['new_organisation'] = [
                'required', 'string', 'max:255',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (Organisation::query()->whereRaw('lower(name) = ?', [Str::lower(trim((string) $value))])->exists()) {
                        $fail('An organisation with this name already exists. Select it from the list instead.');
                    }
                },
            ];
        } else {
            $rules['organisation_id'] = ['required', 'integer', Rule::exists('organisations', 'id')];
        }

        $data = $request->validate($rules, [
            'organisation_id.required' => 'Please select the organisation you are signing up with.',
            'new_organisation.required' => 'Please enter the name of your organisation.',
        ]);

        $user = DB::transaction(function () use ($data, $joiningNewOrganisation) {
            $organisationId = $joiningNewOrganisation
                ? Organisation::query()->create(['name' => trim($data['new_organisation'])])->id
                : (int) $data['organisation_id'];

            $user = new User;
            $user->forceFill([
                'name' => trim($data['name']),
                'email' => Str::lower(trim($data['email'])),
                'phone' => filled($data['phone'] ?? null) ? trim($data['phone']) : null,
                'password' => $data['password'], // hashed by the model cast
                'role' => UserRole::Customer,
                'organisation_id' => $organisationId,
                'email_verified_at' => now(),
            ])->save();

            return $user;
        });

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->route('customer.dashboard')
            ->with('status', 'Welcome to '.config('app.name').', '.$user->first_name.'! Your account is ready.');
    }
}
