<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\Collector;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreResponseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var Collector $collector */
        $collector = $this->route('collector');

        return [
            'score' => ['required', 'integer', 'between:0,10'],
            'comment' => ['nullable', 'string', 'max:1000'],
            'source' => ['nullable', 'string', 'max:100'],
            'attendant_code' => ['nullable', 'string', 'max:20'],
            'attendant_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')
                    ->where('organization_id', $collector->organization_id)
                    ->where('role', UserRole::Attendant->value)
                    ->where('active', true),
            ],
        ];
    }
}
