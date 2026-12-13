<?php

namespace App\Http\Requests\Admin;

use App\Enums\BillingCycle;
use App\Models\ProductPrice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Precio por ciclo de un producto (único por producto+ciclo+moneda). */
class ProductPriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'currency' => config('catalog.currency', 'PEN'),
            'setup_fee' => $this->input('setup_fee', 0) ?: 0,
            'renewal_price' => $this->input('renewal_price') === '' ? null : $this->input('renewal_price'),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var ProductPrice|null $price */
        $price = $this->route('price');

        return [
            'cycle' => [
                'required',
                Rule::in(array_column(BillingCycle::cases(), 'value')),
                Rule::unique('product_prices', 'cycle')
                    ->where('product_id', $this->route('product')?->id)
                    ->where('currency', config('catalog.currency', 'PEN'))
                    ->ignore($price?->id),
            ],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'setup_fee' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'renewal_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'is_active' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'cycle' => 'ciclo',
            'price' => 'precio',
            'setup_fee' => 'costo de instalación',
            'renewal_price' => 'precio de renovación',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'cycle.unique' => 'Este producto ya tiene un precio para ese ciclo; edítalo en la tabla.',
        ];
    }
}
