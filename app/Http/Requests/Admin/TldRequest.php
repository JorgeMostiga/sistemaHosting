<?php

namespace App\Http\Requests\Admin;

use App\Enums\TldCategory;
use App\Models\Tld;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TldRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $tld = ltrim(strtolower(trim((string) $this->input('tld', ''))), '.');

        $this->merge([
            'tld' => $tld,
            'currency' => config('catalog.currency', 'PEN'),
            'promo_register_price' => $this->input('promo_register_price') === '' ? null : $this->input('promo_register_price'),
            'promo_until' => $this->input('promo_until') ?: null,
            'whois_server' => trim((string) $this->input('whois_server', '')) ?: null,
            'requires_documents' => $this->boolean('requires_documents'),
            'is_active' => $this->boolean('is_active'),
            'is_featured' => $this->boolean('is_featured'),
            'sort_order' => $this->input('sort_order', 0),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Tld|null $tld */
        $tld = $this->route('tld');

        return [
            'tld' => ['required', 'string', 'max:30', 'regex:/^[a-z]{2,}(\.[a-z]{2,})?$/', Rule::unique('tlds', 'tld')->ignore($tld?->id)],
            'category' => ['required', Rule::in(array_column(TldCategory::cases(), 'value'))],
            'min_years' => ['required', 'integer', 'min:1', 'max:10'],
            'max_years' => ['required', 'integer', 'min:1', 'max:10', 'gte:min_years'],
            'register_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'renew_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'transfer_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'promo_register_price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'promo_until' => ['nullable', 'date'],
            'whois_server' => ['nullable', 'string', 'max:120'],
            'requires_documents' => ['boolean'],
            'is_active' => ['boolean'],
            'is_featured' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'tld' => 'extensión',
            'category' => 'categoría',
            'min_years' => 'años mínimos',
            'max_years' => 'años máximos',
            'register_price' => 'precio de registro',
            'renew_price' => 'precio de renovación',
            'transfer_price' => 'precio de transferencia',
            'promo_register_price' => 'precio promocional',
            'promo_until' => 'fin de la promoción',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'tld.regex' => 'La extensión va sin punto inicial, en minúsculas (ej. com, pe, com.pe).',
            'tld.unique' => 'Esa extensión ya existe en el catálogo.',
            'max_years.gte' => 'Los años máximos deben ser mayores o iguales a los mínimos.',
        ];
    }
}
