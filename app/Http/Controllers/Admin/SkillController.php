<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SkillRequest;
use App\Models\Category;
use App\Models\Skill;
use Illuminate\Http\Request;

class SkillController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer'],
        ]);

        $skills = Skill::with('category')->withCount(['listings', 'users'])
                ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(
                    fn ($q) => $q->where('name', 'like', "%{$term}%")
                        ->orWhere('description', 'like', "%{$term}%")
                        ->orWhereHas('category', fn ($category) => $category->where('name', 'like', "%{$term}%"))
                ))
                ->when($filters['category'] ?? null, fn ($q, $c) => $q->where('category_id', $c))
                ->orderBy('name')->paginate(20)->withQueryString();
        $editing = $request->filled('edit') ? Skill::find($request->integer('edit')) : null;

        return view('admin.skills', [
            'skills' => $skills,
            'categories' => Category::orderBy('name')->get(),
            'filters' => $filters,
            'editing' => $editing,
        ]);
    }

    public function store(SkillRequest $request)
    {
        Skill::create($request->validated());

        return redirect()->route('admin.skills.index')->with('success', 'Skill created.');
    }

    public function update(SkillRequest $request, Skill $skill)
    {
        $skill->update($request->validated());

        return redirect()->route('admin.skills.index')->with('success', 'Skill updated.');
    }

    public function destroy(Skill $skill)
    {
        if ($skill->listings()->exists()) {
            return back()->with('error', '"'.$skill->name.'" is used by skill listings and cannot be deleted.');
        }
        $skill->delete();

        return back()->with('success', 'Skill deleted.');
    }
}
