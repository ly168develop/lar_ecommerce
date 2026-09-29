<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\ActiveStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->route('category') ? 'categories.update' : 'categories.create');
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('categories', 'slug')->ignore($this->route('category'))],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::enum(ActiveStatus::class)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'image' => ['nullable', 'file', 'mimes:'.implode(',', config('shop.image.mimes')), 'max:'.config('shop.image.max_kb')],
            'remove_image' => ['nullable', 'boolean'],
        ];
    }
}
