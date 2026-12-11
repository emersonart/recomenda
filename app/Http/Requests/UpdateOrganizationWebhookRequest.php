<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateOrganizationWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $url = trim((string) $this->input('detractor_webhook_url'));

        $this->merge([
            'detractor_webhook_url' => $url !== '' ? $url : null,
            'detractor_webhook_secret' => trim((string) $this->input('detractor_webhook_secret')) ?: null,
        ]);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'detractor_webhook_url' => ['nullable', 'url:http,https', 'max:500'],
            'detractor_webhook_secret' => ['nullable', 'string', 'max:120'],
            'clear_secret' => ['sometimes', 'boolean'],
        ];
    }
}
