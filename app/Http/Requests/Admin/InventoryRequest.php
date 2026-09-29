<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class InventoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('inventory.adjust');
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return match ($this->route()->getActionMethod()) {
            'receive' => [
                'quantity' => ['required', 'integer', 'min:1', 'max:10000000'],
                'note' => ['nullable', 'string', 'max:255'],
            ],
            'adjust' => [
                'new_quantity' => ['required', 'integer', 'min:0', 'max:10000000'],
                'reason' => ['required', 'string', 'max:255'],
            ],
            default => [
                'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:100000'],
            ],
        };
    }
}
