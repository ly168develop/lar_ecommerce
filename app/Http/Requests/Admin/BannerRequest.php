<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class BannerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->route('banner') ? 'banners.update' : 'banners.create');
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            // A new banner needs an image; when editing the current one is kept unless replaced.
            'image' => [$this->route('banner') ? 'nullable' : 'required', 'file', 'mimes:'.implode(',', config('shop.image.mimes')), 'max:'.config('shop.image.max_kb')],
            // Only site-relative paths (not protocol-relative // or backslash tricks) or http(s) URLs: never javascript:, data:, etc.
            'link' => ['nullable', 'string', 'max:2048', 'regex:#^(/(?![/\\\\])[^\s\\\\]*|https?://[^\s\\\\]+)$#i'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'show_caption' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['link.regex' => 'Liên kết phải bắt đầu bằng / (trang trong cửa hàng) hoặc http(s)://.'];
    }
}
