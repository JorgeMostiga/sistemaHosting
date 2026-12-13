<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWebdevRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name', '')),
            'email' => strtolower(trim((string) $this->input('email', ''))),
            'phone' => trim((string) $this->input('phone', '')) ?: null,
            'company' => trim((string) $this->input('company', '')) ?: null,
            'description' => trim((string) $this->input('description', '')),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'company' => ['nullable', 'string', 'max:150'],
            'project_type' => ['required', Rule::in(['landing', 'web_corporativa', 'tienda_online', 'sistema_a_medida', 'otro'])],
            'budget_range' => ['nullable', Rule::in(['hasta_1000', '1000_3000', '3000_8000', '8000_mas', 'no_definido'])],
            'deadline' => ['nullable', Rule::in(['urgente', '1_mes', '2_3_meses', 'flexible'])],
            'description' => ['required', 'string', 'min:20', 'max:5000'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            // Honeypot anti-bots: debe llegar vacío (el controller descarta en silencio).
            'website' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'email' => 'correo',
            'phone' => 'teléfono',
            'company' => 'empresa',
            'project_type' => 'tipo de proyecto',
            'budget_range' => 'presupuesto',
            'deadline' => 'plazo',
            'description' => 'descripción del proyecto',
            'product_id' => 'paquete de interés',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'description.min' => 'Cuéntanos un poco más del proyecto (mínimo 20 caracteres).',
            'project_type.in' => 'Elige un tipo de proyecto válido.',
        ];
    }
}
