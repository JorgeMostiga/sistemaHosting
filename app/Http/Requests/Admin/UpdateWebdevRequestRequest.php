<?php

namespace App\Http\Requests\Admin;

use App\Enums\WebdevRequestStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Gestión de una solicitud de desarrollo web: estado, cotización y notas. */
class UpdateWebdevRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'quoted_amount' => $this->input('quoted_amount') === '' ? null : $this->input('quoted_amount'),
            'admin_notes' => trim((string) $this->input('admin_notes', '')) ?: null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(array_column(WebdevRequestStatus::cases(), 'value'))],
            'quoted_amount' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'admin_notes' => ['nullable', 'string', 'max:3000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'status' => 'estado',
            'quoted_amount' => 'monto cotizado',
            'admin_notes' => 'notas internas',
        ];
    }
}
