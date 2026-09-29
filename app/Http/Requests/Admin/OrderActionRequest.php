<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Shared by the order actions (status change, mark paid, refund): an optional staff note. */
class OrderActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('orders.update');
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'status' => [Rule::requiredIf($this->routeIs('admin.orders.status')), Rule::enum(OrderStatus::class)],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
