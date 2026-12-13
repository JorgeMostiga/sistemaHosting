<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name', '')),
            'phone' => trim((string) $this->input('phone', '')) ?: null,
            'company' => trim((string) $this->input('company', '')) ?: null,
            'document_number' => trim((string) $this->input('document_number', '')) ?: null,
            'address' => trim((string) $this->input('address', '')) ?: null,
            'city' => trim((string) $this->input('city', '')) ?: null,
            'country' => strtoupper(trim((string) $this->input('country', ''))) ?: 'PE',
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'company' => ['nullable', 'string', 'max:120'],
            'document_type' => ['nullable', Rule::in(['dni', 'ruc', 'ce', 'passport'])],
            'document_number' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:80'],
            'country' => ['required', 'string', 'size:2'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'phone' => 'teléfono',
            'company' => 'empresa',
            'document_type' => 'tipo de documento',
            'document_number' => 'número de documento',
            'address' => 'dirección',
            'city' => 'ciudad',
            'country' => 'país',
        ];
    }
}
