<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMerchantRequest;
use App\Http\Requests\UpdateMerchantRequest;
use App\Models\Category;
use App\Models\MerchantDirectory;

class MerchantController extends Controller
{
    public function index()
    {
        $merchants  = MerchantDirectory::orderBy('name')->get();
        $categories = Category::orderBy('name')->pluck('name');
        return view('merchants.index', compact('merchants', 'categories'));
    }

    public function store(StoreMerchantRequest $request)
    {
        $data = $request->validated();

        MerchantDirectory::updateOrCreate(
            ['name' => $data['name']],
            $data
        );

        return $request->wantsJson()
            ? response()->json(['status' => 'success'])
            : back()->with('success', 'Đã lưu Merchant.');
    }

    public function update(UpdateMerchantRequest $request, MerchantDirectory $merchant)
    {
        $merchant->update($request->validated());
        return back()->with('success', 'Đã cập nhật Merchant.');
    }

    public function destroy(MerchantDirectory $merchant)
    {
        $merchant->delete();
        return back()->with('success', 'Đã xóa Merchant.');
    }
}