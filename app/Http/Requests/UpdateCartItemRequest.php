<?php

namespace App\Http\Requests;

use App\Enums\BillingCycle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'key' => ['required', 'string', 'max:120'],
            'cycle' => ['nullable', Rule::in(array_column(BillingCycle::cases(), 'value'))],
            'years' => ['nullable', 'integer', 'min:1', 'max:10'],
            'qty' => ['nullable', 'integer', 'min:1', 'max:10'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'key.required' => 'Falta el ítem del carrito.',
            'cycle.in' => 'Ciclo de facturación no válido.',
            'years.min' => 'Mínimo 1 año.',
            'years.max' => 'Máximo 10 años.',
            'qty.min' => 'Cantidad mínima: 1.',
            'qty.max' => 'Cantidad máxima: 10.',
        ];
    }
}
