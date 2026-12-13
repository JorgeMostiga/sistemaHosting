<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'billing_name' => trim((string) $this->input('billing_name', '')),
            'billing_email' => strtolower(trim((string) $this->input('billing_email', ''))),
            'billing_document' => trim((string) $this->input('billing_document', '')) ?: null,
            'billing_phone' => trim((string) $this->input('billing_phone', '')) ?: null,
            'billing_address' => trim((string) $this->input('billing_address', '')) ?: null,
            'billing_city' => trim((string) $this->input('billing_city', '')) ?: null,
            'billing_country' => strtoupper(trim((string) $this->input('billing_country', ''))) ?: 'PE',
            'notes' => trim((string) $this->input('notes', '')) ?: null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'billing_name' => ['required', 'string', 'min:3', 'max:150'],
            'billing_email' => ['required', 'email', 'max:190'],
            'billing_document' => ['nullable', 'string', 'max:30'],
            'billing_phone' => ['nullable', 'string', 'max:30'],
            'billing_address' => ['nullable', 'string', 'max:255'],
            'billing_city' => ['nullable', 'string', 'max:80'],
            'billing_country' => ['required', 'string', 'size:2'],
            'payment_method' => ['required', Rule::in(PaymentMethod::values())],
            'notes' => ['nullable', 'string', 'max:1000'],
            'terms' => ['accepted'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'billing_name' => 'nombre o razón social',
            'billing_email' => 'correo de facturación',
            'billing_document' => 'documento',
            'billing_phone' => 'teléfono',
            'billing_address' => 'dirección',
            'billing_city' => 'ciudad',
            'billing_country' => 'país',
            'payment_method' => 'método de pago',
            'notes' => 'notas',
            'terms' => 'términos del servicio',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'payment_method.in' => 'Elige un método de pago válido.',
            'terms.accepted' => 'Debes aceptar los términos del servicio para confirmar el pedido.',
        ];
    }
}
