<?php

namespace App\Http\Requests\Admin;

use App\Models\SystemVersion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SystemVersionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'version' => trim((string) $this->input('version', '')),
            'released_at' => $this->input('released_at') ?: null,
            'file_path' => trim((string) $this->input('file_path', '')) ?: null,
            'is_current' => $this->boolean('is_current'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var SystemVersion|null $version */
        $version = $this->route('version');

        return [
            'version' => [
                'required', 'string', 'max:20', 'regex:/^[0-9A-Za-z.\-]+$/',
                Rule::unique('system_versions', 'version')
                    ->where('product_id', $this->route('product')?->id)
                    ->ignore($version?->id),
            ],
            'changelog' => ['nullable', 'string', 'max:3000'],
            'file_path' => ['nullable', 'string', 'max:255'],
            'released_at' => ['nullable', 'date'],
            'is_current' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'version' => 'versión',
            'changelog' => 'changelog',
            'released_at' => 'fecha de lanzamiento',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'version.unique' => 'Esa versión ya existe para este sistema.',
            'version.regex' => 'La versión solo admite números, letras, puntos y guiones (ej. 2.1.0).',
        ];
    }
}
