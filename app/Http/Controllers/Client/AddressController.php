<?php

declare(strict_types=1);

namespace App\Http\Controllers\Client;

use App\Actions\Client\ManageAddresses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Client\AddressRequest;
use App\Models\Address;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function index(Request $request): View
    {
        return view('client.addresses.index', [
            'addresses' => $request->user()->addresses()->orderByDesc('is_default')->orderBy('id')->get(),
            'max' => ManageAddresses::MAX,
        ]);
    }

    public function store(AddressRequest $request, ManageAddresses $addresses): RedirectResponse
    {
        $addresses->create($request->user(), $request->safe()->except('is_default'), $request->boolean('is_default'));

        return redirect()->route('addresses.index')->with('status', 'Đã thêm địa chỉ.');
    }

    public function edit(Address $address): View
    {
        $this->authorize('update', $address);

        return view('client.addresses.edit', ['address' => $address]);
    }

    public function update(AddressRequest $request, Address $address, ManageAddresses $addresses): RedirectResponse
    {
        $this->authorize('update', $address);
        $addresses->update($address, $request->safe()->except('is_default'), $request->boolean('is_default'));

        return redirect()->route('addresses.index')->with('status', 'Đã cập nhật địa chỉ.');
    }

    public function default(Request $request, Address $address, ManageAddresses $addresses): RedirectResponse
    {
        $this->authorize('update', $address);
        $addresses->setDefault($request->user(), $address);

        return back()->with('status', 'Đã đặt làm địa chỉ mặc định.');
    }

    public function destroy(Address $address, ManageAddresses $addresses): RedirectResponse
    {
        $this->authorize('delete', $address);
        $addresses->delete($address);

        return redirect()->route('addresses.index')->with('status', 'Đã xoá địa chỉ.');
    }
}
