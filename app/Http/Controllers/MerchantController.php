<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\MerchantDirectory;
use Illuminate\Http\Request;

class MerchantController extends Controller
{
    public function index()
    {
        $merchants  = MerchantDirectory::orderBy('merchant_name')->get();
        $categories = Category::orderBy('category_name')->pluck('category_name');
        return view('merchants.index', compact('merchants', 'categories'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'merchant_name'      => ['required', 'string', 'max:255'],
            'suggested_category' => ['nullable', 'string', 'max:100'],
            'description'        => ['nullable', 'string'],
        ]);

        MerchantDirectory::updateOrCreate(
            ['merchant_name' => $data['merchant_name']],
            $data
        );

        return $request->wantsJson()
            ? response()->json(['status' => 'success'])
            : back()->with('success', 'Đã lưu Merchant.');
    }

    public function update(Request $request, MerchantDirectory $merchant)
    {
        $data = $request->validate([
            'suggested_category' => ['nullable', 'string', 'max:100'],
            'description'        => ['nullable', 'string'],
        ]);

        $merchant->update($data);
        return back()->with('success', 'Đã cập nhật Merchant.');
    }

    public function destroy(MerchantDirectory $merchant)
    {
        $merchant->delete();
        return back()->with('success', 'Đã xóa Merchant.');
    }

    public function lookup(Request $request)
    {
        $kw = trim($request->query('keyword', ''));
        $merchant = MerchantDirectory::where('merchant_name', 'LIKE', "%{$kw}%")->first();

        return response()->json([
            'found'    => (bool) $merchant,
            'merchant' => $merchant,
        ]);
    }
}