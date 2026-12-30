<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Validates a request that creates an admin or organiser account.
 */
class StoreStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdministrator() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $actor */
        $actor = $this->user();

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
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
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return [
            'role.in' => 'You can only create admin or organiser accounts.',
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
