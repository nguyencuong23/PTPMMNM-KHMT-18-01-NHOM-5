<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserAddressRequest;
use App\Models\UserAddress;
use Illuminate\Http\Request;

class AddressController extends Controller
{
    public function index(Request $request)
    {
        $addresses = $request->user()->addresses()
            ->orderByDesc('is_default')
            ->latest('id')
            ->get();

        $editId = $request->integer('edit');
        $editing = $editId ? $addresses->firstWhere('id', $editId) : null;

        return view('addresses', compact('addresses', 'editing'));
    }

    public function store(UserAddressRequest $request)
    {
        if (UserAddress::saveForUser($request->user(), $request->validated(), null, $request->boolean('is_default')) === null) {
            return redirect()->route('addresses.index')
                ->with('error', 'Bạn chỉ có thể lưu tối đa '.UserAddress::MAX_PER_USER.' địa chỉ. Vui lòng sửa hoặc xóa bớt địa chỉ cũ.');
        }

        return redirect()->route('addresses.index')->with('status', 'Đã thêm địa chỉ giao hàng.');
    }

    public function update(UserAddressRequest $request, UserAddress $address)
    {
        abort_unless($address->user_id === $request->user()->id, 403);

        UserAddress::saveForUser($request->user(), $request->validated(), $address, $request->boolean('is_default'));

        return redirect()->route('addresses.index')->with('status', 'Đã cập nhật địa chỉ giao hàng.');
    }

    public function setDefault(Request $request, UserAddress $address)
    {
        abort_unless($address->user_id === $request->user()->id, 403);

        UserAddress::setDefault($request->user(), $address);

        return redirect()->route('addresses.index')->with('status', 'Đã đặt làm địa chỉ mặc định.');
    }

    public function destroy(Request $request, UserAddress $address)
    {
        abort_unless($address->user_id === $request->user()->id, 403);

        UserAddress::deleteForUser($request->user(), $address);

        return redirect()->route('addresses.index')->with('status', 'Đã xóa địa chỉ giao hàng.');
    }
}
