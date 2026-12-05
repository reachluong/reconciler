<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::orderBy('category_name')->get();
        return view('categories.index', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category_name'        => ['required', 'string', 'max:100', 'unique:categories,category_name'],
            'category_description' => ['nullable', 'string'],
        ]);

        Category::create($data);
        return back()->with('success', 'Đã thêm Category.');
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate([
            'category_name'        => ['required', 'string', 'max:100', 'unique:categories,category_name,' . $category->id],
            'category_description' => ['nullable', 'string'],
        ]);

        $category->update($data);
        return back()->with('success', 'Đã cập nhật Category.');
    }

    public function destroy(Category $category)
    {
        $category->delete();
        return back()->with('success', 'Đã xóa Category.');
    }
}