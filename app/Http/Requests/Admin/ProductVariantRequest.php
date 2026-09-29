<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Support\VariantOptions;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Fields are nested under `variant[...]` so old input / errors never collide
 * with the product form that lives on the same page.
 */
class ProductVariantRequest extends FormRequest
{
    protected $errorBag = 'variant';

    public function authorize(): bool
    {
        return $this->user()->can('products.update');
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'variant' => ['required', 'array'],
            'variant.name' => ['required', 'string', 'max:255'],
            'variant.sku' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('product_variants', 'sku')->ignore($this->route('variant'))],
            'variant.options_text' => ['required', 'string', 'max:500'],
            'variant.price' => ['nullable', 'integer', 'min:0', 'max:9999999999'],
            'variant.sale_price' => ['nullable', 'integer', 'min:0', 'lt:variant.price'],
            'variant.is_active' => ['nullable', 'boolean'],
            'variant.stock' => ['nullable', 'integer', 'min:0', 'max:10000000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'variant.name' => 'tên biến thể',
            'variant.sku' => 'SKU',
            'variant.options_text' => 'thuộc tính',
            'variant.price' => 'giá riêng',
            'variant.sale_price' => 'giá khuyến mãi',
            'variant.stock' => 'tồn kho',
        ];
    }

    public function messages(): array
    {
        return [
            'variant.sku.regex' => 'SKU chỉ gồm chữ, số, dấu chấm, gạch ngang và gạch dưới.',
            'variant.sale_price.lt' => 'Giá khuyến mãi phải nhỏ hơn giá riêng.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $text = $this->input('variant.options_text');

            if (filled($text) && VariantOptions::parse($text) === null) {
                $validator->errors()->add('variant.options_text', 'Thuộc tính phải có dạng "Tên: Giá trị", cách nhau bằng dấu chấm phẩy. Ví dụ: Size: M; Màu: Đỏ.');
            }
        });
    }
}
