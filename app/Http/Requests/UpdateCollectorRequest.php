<?php

namespace App\Http\Requests;

use App\Enums\AttendantMode;
use App\Enums\CollectorType;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCollectorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('type')) {
            $this->merge(['type' => CollectorType::Kiosk->value]);
        }

        if (! $this->filled('attendant_mode')) {
            $this->merge(['attendant_mode' => AttendantMode::Ask->value]);
        }

        if ($this->input('attendant_mode') !== AttendantMode::Fixed->value) {
            $this->merge(['fixed_attendant_id' => null]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();

        return [
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in([CollectorType::Kiosk->value, CollectorType::Link->value])],
            'question' => ['required', 'string', 'max:255'],
            'color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'attendant_mode' => ['required', Rule::enum(AttendantMode::class)],
            'fixed_attendant_id' => [
                'nullable',
                'required_if:attendant_mode,fixed',
                'integer',
                Rule::exists('users', 'id')
                    ->where('organization_id', $user->organization_id)
                    ->where('role', UserRole::Attendant->value)
                    ->where('active', true),
            ],
            'active' => ['required', 'boolean'],
        ];
    }
}
