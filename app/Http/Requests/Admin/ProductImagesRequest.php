<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ProductImagesRequest extends FormRequest
{
    protected $errorBag = 'images';

    public function authorize(): bool
    {
        return $this->user()->can('products.update');
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'images' => ['required', 'array', 'min:1', 'max:'.config('shop.image.max_per_product')],
            'images.*' => ['file', 'mimes:'.implode(',', config('shop.image.mimes')), 'max:'.config('shop.image.max_kb')],
        ];
    }

    public function messages(): array
    {
        return [
            'images.*.mimes' => 'Ảnh phải là JPG, PNG hoặc WebP.',
            'images.*.max' => 'Mỗi ảnh tối đa '.(config('shop.image.max_kb') / 1024).'MB.',
        ];
    }
}
