<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAttendantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => strtolower(trim((string) $this->input('email'))),
            'code' => strtoupper(trim((string) $this->input('code'))),
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();

        /** @var User $attendant */
        $attendant = $this->route('attendant');

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($attendant->id),
            ],
            'code' => [
                'required',
                'string',
                'alpha_num',
                'max:20',
                Rule::unique('users', 'code')
                    ->where('organization_id', $user->organization_id)
                    ->ignore($attendant->id),
            ],
            'password' => ['nullable', 'string', 'min:8'],
            'active' => ['required', 'boolean'],
        ];
    }
}
