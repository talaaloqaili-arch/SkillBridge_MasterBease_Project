<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Skill;
use App\Models\User;
use App\Models\UserSkillListing;
use App\Services\MatchService;
use Illuminate\Http\Request;

/** Explore Students + student profiles (visible to signed-in users only). */
class StudentController extends Controller
{
    public function index(Request $request, MatchService $matches)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'matches' => ['nullable', 'boolean'],
        ]);
        $me = $request->user();
        $complementaryUsers = $matches->complementaryUsersQuery($me);

        $students = User::students()->active()
            ->where('id', '!=', $me->id)
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$term}%")
                ->orWhereHas('skills', fn ($q) => $q->where('name', 'like', "%{$term}%"))))
            ->when($filters['category'] ?? null, function ($q, $slug) {
                $category = Category::query()->get(['id', 'name'])
                    ->first(fn (Category $item) => $item->slug === $slug);
                $q->whereHas('skills.category', fn ($q) => $category
                    ? $q->whereKey($category->id)
                    : $q->whereRaw('1 = 0'));
            })
            ->when($request->boolean('matches'), fn ($q) => $q->whereIn('users.id', $complementaryUsers->select('users.id')))
            ->with(['knownSkills', 'wantedSkills'])
            ->withAvg('reviewsReceived', 'rating')
            ->orderBy('name')
            ->paginate(12)->withQueryString();
        $complementary = $matches->complementaryUserIds($me, $students->getCollection()->pluck('id')->all());

        return view('dashboard.students.index', [
            'students' => $students,
            'filters' => $filters,
            'complementary' => $complementary,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function show(User $user)
    {
        abort_if(! $user->is_active || $user->isAdmin(), 404);

        $user->loadAvg('reviewsReceived', 'rating')->loadCount('reviewsReceived');

        $known = $user->listings()
            ->where('status', UserSkillListing::STATUS_ACTIVE)
            ->where('listing_type', UserSkillListing::TYPE_OFFER)
            ->with('skill.category')->get()->unique('skill_id');
        $wanted = $user->listings()
            ->where('status', UserSkillListing::STATUS_ACTIVE)
            ->where('listing_type', UserSkillListing::TYPE_REQUEST)
            ->with('skill.category')->get()->unique('skill_id');
        $listings = $user->listings()->where('status', UserSkillListing::STATUS_ACTIVE)
            ->with('skill.category')->latest()->get();

        return view('dashboard.students.show', [
            'student' => $user,
            'known' => $known,
            'wanted' => $wanted,
            'listings' => $listings,
            'availability' => $user->availabilities()->get(),
            'reviews' => $user->reviewsReceived()->with('reviewer')->latest()->take(10)->get(),
        ]);
    }

    public function matches(Request $request, MatchService $matches)
    {
        $filters = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'skill_id' => ['nullable', 'integer', 'exists:skills,id'],
            'min_score' => ['nullable', 'integer', 'between:0,100'],
            'proficiency_level' => ['nullable', 'in:beginner,intermediate,advanced,expert'],
            'mutual_only' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'in:best,compatibility,recent'],
        ]);

        $matches = $matches->recommendedStudents($request->user(), [
            'category_id' => isset($filters['category_id']) ? (int) $filters['category_id'] : null,
            'skill_id' => isset($filters['skill_id']) ? (int) $filters['skill_id'] : null,
            'min_score' => isset($filters['min_score']) ? (int) $filters['min_score'] : null,
            'proficiency_level' => $filters['proficiency_level'] ?? null,
            'mutual_only' => $request->boolean('mutual_only'),
            'sort' => $filters['sort'] ?? 'best',
        ]);

        $myOfferings = $request->user()->listings()->active()->offering()->with('skill')->get()->unique('skill_id');

        return view('dashboard.students.matches', [
            'matches' => $matches,
            'filters' => $filters,
            'categories' => Category::orderBy('name')->get(),
            'skills' => Skill::with('category')->orderBy('name')->get(),
            'myOfferings' => $myOfferings,
        ]);
    }
}
