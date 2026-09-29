<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\CouponType;
use App\Services\CouponService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->route('coupon') ? 'coupons.update' : 'coupons.create');
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => CouponService::normalise($this->input('code'))]);
        }
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $percent = $this->input('type') === CouponType::Percent->value;

        return [
            'code' => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('coupons', 'code')->ignore($this->route('coupon'))],
            'type' => ['required', Rule::enum(CouponType::class)],
            'value' => ['required', 'integer', 'min:1', $percent ? 'max:100' : 'max:9999999999'],
            'min_order_total' => ['nullable', 'integer', 'min:0', 'max:9999999999'],
            'max_discount' => ['nullable', 'integer', 'min:1', 'max:9999999999'],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:10000000'],
            'per_user_limit' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['code.regex' => 'Mã chỉ gồm chữ in hoa, số, dấu gạch ngang và gạch dưới.'];
    }
}
