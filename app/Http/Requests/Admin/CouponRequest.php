<?php

namespace App\Http\Requests\Admin;

use App\Enums\CouponType;
use App\Http\Controllers\Admin\MarketingController;
use App\Models\Coupon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // route middleware checks marketing.manage
    }

    protected function prepareForValidation(): void
    {
        MarketingController::toUtc($this, ['starts_at', 'ends_at']);
        $this->merge(['code' => strtoupper(trim((string) $this->input('code')))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $coupon = $this->route('coupon');

        return [
            'code' => ['required', 'alpha_dash', 'max:30', Rule::unique('coupons', 'code')->ignore($coupon instanceof Coupon ? $coupon->id : null)],
            'type' => ['required', Rule::enum(CouponType::class)],
            'value' => ['exclude_if:type,free_shipping', 'required', 'numeric', 'gt:0', Rule::when($this->input('type') === 'percent', ['integer', 'max:100'])],
            'min_order' => ['nullable', 'numeric', 'min:0'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'uses_per_user' => ['nullable', 'integer', 'min:1'],
            'first_purchase_only' => ['boolean'],
            'is_active' => ['boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'brands' => ['array'],
            'brands.*' => ['integer', 'exists:brands,id'],
            'categories' => ['array'],
            'categories.*' => ['integer', 'exists:categories,id'],
            'products' => ['array'],
            'products.*' => ['integer', 'exists:products,id'],
        ];
    }

    /** @return array<string, mixed> */
    public function attributesForModel(): array
    {
        $type = CouponType::from($this->string('type')->value());

        return [
            'code' => $this->input('code'),
            'type' => $type,
            'value' => match ($type) {
                CouponType::Percent => (int) $this->input('value'),
                CouponType::Fixed => (int) round((float) $this->input('value') * 100),
                CouponType::FreeShipping => 0,
            },
            'min_order_cents' => $this->filled('min_order') ? (int) round((float) $this->input('min_order') * 100) : 0,
            'max_uses' => $this->input('max_uses'),
            'uses_per_user' => $this->input('uses_per_user'),
            'first_purchase_only' => $this->boolean('first_purchase_only'),
            'is_active' => $this->boolean('is_active'),
            'starts_at' => $this->input('starts_at'),
            'ends_at' => $this->input('ends_at'),
            'restrictions' => array_filter([
                'brands' => array_map('intval', (array) $this->input('brands', [])),
                'categories' => array_map('intval', (array) $this->input('categories', [])),
                'products' => array_map('intval', (array) $this->input('products', [])),
            ]) ?: null,
        ];
    }
}
