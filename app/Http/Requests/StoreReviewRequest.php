<?php

namespace App\Http\Requests;

use App\Models\Review;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => trim((string) $this->input('title', '')) ?: null,
            'body' => trim((string) $this->input('body', '')),
            'product_id' => $this->input('product_id') !== '' ? $this->input('product_id') : null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'title' => ['nullable', 'string', 'max:120'],
            'body' => ['required', 'string', 'min:20', 'max:1200'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            // Honeypot: campo oculto que solo los bots rellenan.
            'website' => ['nullable', 'string'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $user = $this->user();
            if ($user === null) {
                return;
            }

            $productId = $this->input('product_id');

            if ($productId === null) {
                $exists = Review::where('user_id', $user->id)->whereNull('product_id')->exists();
                if ($exists) {
                    $validator->errors()->add('product_id', 'Ya publicaste una reseña general de la plataforma. Puedes editar tu opinión reseñando un producto concreto.');
                }
            } else {
                $exists = Review::where('user_id', $user->id)->where('product_id', $productId)->exists();
                if ($exists) {
                    $validator->errors()->add('product_id', 'Ya reseñaste este producto. ¡Gracias por tu opinión!');
                }
            }
        });
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'rating' => 'calificación',
            'title' => 'título',
            'body' => 'reseña',
            'product_id' => 'producto',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'rating.required' => 'Elige una calificación de 1 a 5 estrellas.',
            'rating.between' => 'La calificación debe estar entre 1 y 5 estrellas.',
            'body.required' => 'Cuéntanos tu experiencia en unas líneas.',
            'body.min' => 'Tu reseña debe tener al menos 20 caracteres.',
            'body.max' => 'Tu reseña no puede superar los 1200 caracteres.',
        ];
    }
}
