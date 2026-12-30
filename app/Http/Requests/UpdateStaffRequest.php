<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates a request that updates an existing admin or organiser account.
 */
class UpdateStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();
        $staff = $this->route('staff');

        return $actor?->isAdministrator() && $staff instanceof User && $staff->isManageableBy($actor);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $actor */
        $actor = $this->user();
        /** @var User $staff */
        $staff = $this->route('staff');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($staff->getKey())],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => [
                'required',
                Rule::enum(UserRole::class)->only(UserRole::creatableByAdmin()),
            ],
            'organisation_id' => [
                $actor->isSuperAdmin() ? 'nullable' : 'exclude',
                'integer',
                Rule::exists('organisations', 'id'),
                Rule::requiredIf(fn () => $this->input('role') === UserRole::Organiser->value),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'role.in' => 'Accounts can only be admins or organisers.',
            'organisation_id.required' => 'Please choose an organisation for the organiser.',
        ];
    }

    public function attributes(): array
    {
        return [
            'organisation_id' => 'organisation',
            'role' => 'account type',
        ];
    }
}
