<?php

declare(strict_types=1);

namespace App\Http\Requests\Client;

use App\Enums\PaymentMethod;
use App\Models\Address;
use App\Services\Payments\PaymentManager;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            // Either one of the customer's saved addresses (never someone else's) or a new one.
            'address_id' => ['nullable', 'integer', Rule::exists('addresses', 'id')->where('user_id', $this->user()->id)],
            'address' => ['nullable', 'required_without:address_id', 'array'],
            'address.recipient_name' => ['required_without:address_id', 'nullable', 'string', 'max:255'],
            'address.phone' => ['required_without:address_id', 'nullable', 'string', 'regex:/^[0-9+\-\s().]{8,30}$/'],
            'address.line1' => ['required_without:address_id', 'nullable', 'string', 'max:255'],
            'address.line2' => ['nullable', 'string', 'max:255'],
            'address.ward' => ['nullable', 'string', 'max:255'],
            'address.district' => ['nullable', 'string', 'max:255'],
            'address.city' => ['required_without:address_id', 'nullable', 'string', 'max:255'],
            'address.province' => ['nullable', 'string', 'max:255'],
            'address.postal_code' => ['nullable', 'string', 'max:20'],
            'save_address' => ['nullable', 'boolean'],

            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['required', 'string', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'regex:/^[0-9+\-\s().]{8,30}$/'],
            'note' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', Rule::in(array_map(fn (PaymentMethod $m) => $m->value, app(PaymentManager::class)->available()))],
            'expected_total' => ['required', 'integer', 'min:0'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'address.recipient_name' => 'tên người nhận',
            'address.phone' => 'số điện thoại người nhận',
            'address.line1' => 'địa chỉ',
            'address.city' => 'tỉnh/thành phố',
            'customer_name' => 'họ tên',
            'customer_email' => 'email',
            'customer_phone' => 'số điện thoại',
            'payment_method' => 'phương thức thanh toán',
        ];
    }

    /** @return array<string, string|null> */
    public function shippingAddress(): array
    {
        if ($this->filled('address_id')) {
            $saved = Address::where('user_id', $this->user()->id)->findOrFail($this->integer('address_id'));

            return $saved->only(['recipient_name', 'phone', 'line1', 'line2', 'ward', 'district', 'city', 'province', 'postal_code']);
        }

        return collect($this->validated('address'))
            ->only(['recipient_name', 'phone', 'line1', 'line2', 'ward', 'district', 'city', 'province', 'postal_code'])
            ->map(fn ($v) => $v === null || $v === '' ? null : $v)
            ->all();
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'address.required_without' => 'Vui lòng chọn một địa chỉ đã lưu hoặc nhập địa chỉ giao hàng.',
            'address.recipient_name.required_without' => 'Vui lòng nhập tên người nhận.',
            'address.phone.required_without' => 'Vui lòng nhập số điện thoại người nhận.',
            'address.phone.regex' => 'Số điện thoại người nhận không hợp lệ.',
            'address.line1.required_without' => 'Vui lòng nhập địa chỉ (số nhà, tên đường).',
            'address.city.required_without' => 'Vui lòng nhập tỉnh/thành phố.',
        ];
    }
}
