<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Categories are never deleted. A deactivated one cannot be picked for new entries but stays on old ones. */
class CategoryController extends Controller
{
    public function index()
    {
        return view('categories.index', [
            'groups' => Category::groups(),
            'categories' => Category::orderByDesc('is_active')->orderBy('name')->get()->groupBy('section'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'section' => ['required', Rule::in(array_keys(Category::groups()))],
            'name' => ['required', 'string', 'max:100', Rule::unique('categories')->where('section', $request->input('section'))],
        ]);

        DB::transaction(fn () => Category::create($data));

        return back()->with('success', __('Category added.'));
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories')->where('section', $category->section)->ignore($category)],
            'is_active' => ['required', 'boolean'],
        ]);

        DB::transaction(fn () => $category->update($data));

        return back()->with('success', __('Category updated.'));
    }
}
