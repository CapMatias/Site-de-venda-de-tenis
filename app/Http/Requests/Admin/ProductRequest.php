<?php

namespace App\Http\Requests\Admin;

use App\Enums\Gender;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Product|null $product */
        $product = $this->route('product');

        return [
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'alpha_dash', 'max:180', Rule::unique('products', 'slug')->ignore($product)],
            'reference' => ['nullable', 'string', 'max:40', Rule::unique('products', 'reference')->ignore($product)],
            'brand_id' => ['required', 'integer', 'exists:brands,id'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'gender' => ['required', Rule::enum(Gender::class)],
            'description' => ['nullable', 'string', 'max:20000'],
            'specs' => ['array', 'max:30'],
            'specs.*.key' => ['required', 'string', 'max:60'],
            'specs.*.value' => ['required', 'string', 'max:255'],
            'is_active' => ['boolean'],
            'is_featured' => ['boolean'],
            'launched_at' => ['nullable', 'date'],
            'seo_title' => ['nullable', 'string', 'max:70'],
            'seo_description' => ['nullable', 'string', 'max:160'],
            'google_category' => ['nullable', 'string', 'max:255'],
            'ncm' => ['nullable', 'digits:8'],
            'tax_origin' => ['nullable', 'integer', 'between:0,8'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'specs.*.key.required' => 'Preencha o nome da especificação.',
            'specs.*.value.required' => 'Preencha o valor da especificação.',
            'ncm.digits' => 'O NCM tem 8 dígitos.',
        ];
    }
}
