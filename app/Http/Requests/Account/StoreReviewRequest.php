<?php

namespace App\Http\Requests\Account;

use App\Enums\ReviewFit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReviewRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'title' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'min:20', 'max:2000'],
            'fit' => ['nullable', Rule::enum(ReviewFit::class)],
            'photos' => ['nullable', 'array', 'max:5'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'rating.*' => 'Dê uma nota de 1 a 5 estrelas.',
            'title.required' => 'Escreva um título.',
            'body.required' => 'Conte como foi a sua experiência.',
            'body.min' => 'Escreva pelo menos 20 caracteres.',
            'photos.max' => 'Envie no máximo 5 fotos.',
            'photos.*.mimes' => 'As fotos devem ser JPG, PNG ou WebP.',
            'photos.*.image' => 'As fotos devem ser JPG, PNG ou WebP.',
            'photos.*.max' => 'Cada foto pode ter até 5 MB.',
        ];
    }
}
