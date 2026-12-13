<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReportPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'reference' => trim((string) $this->input('reference', '')),
            'notes' => trim((string) $this->input('notes', '')) ?: null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'reference' => ['required', 'string', 'min:4', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'reference' => 'número de operación',
            'notes' => 'comentario',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'reference.min' => 'Ingresa el número de operación que aparece en tu constancia de pago.',
        ];
    }
}
