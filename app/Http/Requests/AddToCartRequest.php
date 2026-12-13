<?php

namespace App\Http\Requests;

use App\Enums\BillingCycle;
use App\Models\Product;
use App\Models\Tld;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddToCartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Ojo: los campos del "otro" kind llegan como '' y deben quedar null
        // para que las reglas nullable/exists no fallen (p. ej. tld en kind=product).
        $this->merge([
            'kind' => strtolower(trim((string) $this->input('kind', ''))),
            'cycle' => strtolower(trim((string) $this->input('cycle', ''))) ?: null,
            'label' => strtolower(trim((string) $this->input('label', ''))) ?: null,
            'tld' => ltrim(strtolower(trim((string) $this->input('tld', ''))), '.') ?: null,
            'action' => strtolower(trim((string) $this->input('action', 'register'))) ?: 'register',
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::in(['product', 'domain'])],

            'product_id' => ['required_if:kind,product', 'nullable', 'integer', 'exists:products,id'],
            'cycle' => ['required_if:kind,product', 'nullable', Rule::in(array_column(BillingCycle::cases(), 'value'))],
            'qty' => ['nullable', 'integer', 'min:1', 'max:10'],

            'label' => ['required_if:kind,domain', 'nullable', 'string', 'max:63', 'regex:/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/'],
            'tld' => ['required_if:kind,domain', 'nullable', 'string', 'max:30', 'exists:tlds,tld'],
            'action' => ['nullable', Rule::in(['register', 'transfer'])],
            'years' => ['nullable', 'integer', 'min:1', 'max:10'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if ($this->input('kind') === 'product') {
                $product = Product::active()->with('prices')->find((int) $this->input('product_id'));
                $cycle = BillingCycle::tryFrom((string) $this->input('cycle'));

                if (! $product || ! $cycle || $product->priceFor($cycle) === null) {
                    $validator->errors()->add('cycle', 'El producto o el ciclo elegido no están disponibles.');
                }
            } else {
                $tld = Tld::active()->where('tld', (string) $this->input('tld'))->first();

                if (! $tld) {
                    $validator->errors()->add('tld', 'La extensión elegida no está disponible.');
                }
            }
        });
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'product_id.required_if' => 'Falta el producto.',
            'product_id.exists' => 'El producto no existe.',
            'cycle.required_if' => 'Elige un ciclo de facturación.',
            'cycle.in' => 'Ciclo de facturación no válido.',
            'label.required_if' => 'Falta el nombre del dominio.',
            'label.regex' => 'El dominio solo admite letras, números y guiones (sin empezar ni terminar en guion).',
            'tld.exists' => 'La extensión no está disponible.',
        ];
    }
}
