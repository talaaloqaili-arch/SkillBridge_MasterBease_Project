<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $editing = $request->filled('edit') ? Category::find($request->integer('edit')) : null;

        return view('admin.categories', [
            'categories' => Category::withCount('skills')->orderBy('name')->paginate(50),
            'editing' => $editing,
        ]);
    }

    public function store(CategoryRequest $request)
    {
        Category::create($request->validated());

        return redirect()->route('admin.categories.index')->with('success', 'Category created.');
    }

    public function update(CategoryRequest $request, Category $category)
    {
        $category->update($request->validated());

        return redirect()->route('admin.categories.index')->with('success', 'Category updated.');
    }

    public function destroy(Category $category)
    {
        if ($category->skills()->exists()) {
            return back()->with('error', 'Move or delete the skills in "'.$category->name.'" before deleting it.');
        }
        $category->delete();

        return back()->with('success', 'Category deleted.');
    }
}
