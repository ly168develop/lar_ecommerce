<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\ActiveStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BrandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->route('brand') ? 'brands.update' : 'brands.create');
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('brands', 'slug')->ignore($this->route('brand'))],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::enum(ActiveStatus::class)],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'logo' => ['nullable', 'file', 'mimes:'.implode(',', config('shop.image.mimes')), 'max:'.config('shop.image.max_kb')],
            'remove_logo' => ['nullable', 'boolean'],
        ];
    }
}
