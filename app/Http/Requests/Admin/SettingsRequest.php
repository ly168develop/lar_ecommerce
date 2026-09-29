<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('settings.update');
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'store_name' => ['required', 'string', 'max:100'],
            'store_tagline' => ['nullable', 'string', 'max:150'],
            'store_phone' => ['nullable', 'string', 'regex:/^[0-9+\-\s().]{8,30}$/'],
            'store_email' => ['nullable', 'email', 'max:255'],
            'store_address' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'shipping_flat_rate' => ['required', 'integer', 'min:0', 'max:10000000'],
            'shipping_free_threshold' => ['required', 'integer', 'min:0', 'max:1000000000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'store_name' => 'tên cửa hàng', 'store_phone' => 'số điện thoại', 'store_email' => 'email liên hệ',
            'shipping_flat_rate' => 'phí vận chuyển', 'shipping_free_threshold' => 'ngưỡng miễn phí vận chuyển',
        ];
    }
}
