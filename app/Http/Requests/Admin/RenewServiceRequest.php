<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class RenewServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'periods' => ['nullable', 'integer', 'min:1', 'max:10'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['periods' => 'períodos'];
    }
}
