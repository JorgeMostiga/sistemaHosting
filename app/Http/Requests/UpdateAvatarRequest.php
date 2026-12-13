<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAvatarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'avatar' => [
                'required', 'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048', // 2 MB
                'dimensions:min_width=80,min_height=80,max_width=6000,max_height=6000',
            ],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['avatar' => 'foto de perfil'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'avatar.required' => 'Elige una imagen para tu perfil.',
            'avatar.image' => 'El archivo debe ser una imagen.',
            'avatar.mimes' => 'Formatos permitidos: JPG, PNG o WebP.',
            'avatar.max' => 'La foto no puede pesar más de 2 MB.',
            'avatar.dimensions' => 'La imagen debe medir al menos 80×80 píxeles.',
            'avatar.uploaded' => 'La foto no se pudo subir: revisa que pese menos de 2 MB.',
        ];
    }
}
