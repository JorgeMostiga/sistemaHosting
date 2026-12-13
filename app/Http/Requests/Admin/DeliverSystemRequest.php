<?php

namespace App\Http\Requests\Admin;

use App\Enums\DeliveryStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Entrega de un sistema licenciado: versión, descarga, credenciales y estado. */
class DeliverSystemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        foreach (['system_version_id', 'download_url', 'access_url', 'access_user', 'access_password', 'access_notes', 'notes'] as $key) {
            if ($this->input($key) === '') {
                $this->merge([$key => null]);
            }
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(array_column(DeliveryStatus::cases(), 'value'))],
            'system_version_id' => [
                'nullable', 'integer',
                Rule::exists('system_versions', 'id')->where('product_id', $this->route('delivery')?->product_id),
            ],
            'download_url' => ['nullable', 'url', 'max:255'],
            'access_url' => ['nullable', 'url', 'max:255'],
            'access_user' => ['nullable', 'string', 'max:120'],
            'access_password' => ['nullable', 'string', 'max:120'],
            'access_notes' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'status' => 'estado de entrega',
            'system_version_id' => 'versión',
            'download_url' => 'URL de descarga',
            'access_url' => 'URL de acceso',
            'access_user' => 'usuario',
            'access_password' => 'contraseña',
            'notes' => 'notas',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'system_version_id.exists' => 'La versión elegida no pertenece a este sistema.',
        ];
    }
}
