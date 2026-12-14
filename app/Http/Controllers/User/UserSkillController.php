<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserSkillRequest;
use App\Models\Category;
use App\Models\UserSkill;
use App\Models\UserSkillListing;
use App\Services\PlatformSettings;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** The teaching and learning skill views are backed by user_skill_listings. */
class UserSkillController extends Controller
{
    public function __construct(private PlatformSettings $settings) {}

    public function index(Request $request)
    {
        return $this->page($request, wanted: false);
    }

    public function learning(Request $request)
    {
        return $this->page($request, wanted: true);
    }

    private function page(Request $request, bool $wanted)
    {
        $user = $request->user();
        $type = $wanted ? UserSkillListing::TYPE_REQUEST : UserSkillListing::TYPE_OFFER;
        $items = $user->listings()
            ->where('listing_type', $type)
            ->with('skill.category')->latest()->paginate(10)->withQueryString();

        $taken = $user->listings()->where('listing_type', $type)->pluck('skill_id');

        $categories = Category::with(['skills' => fn ($q) => $q->whereNotIn('id', $taken)->orderBy('name')])
            ->orderBy('name')->get();

        return view('dashboard.skills', compact('wanted', 'items', 'categories'));
    }

    public function store(UserSkillRequest $request)
    {
        $user = $request->user();
        $data = $request->validated();
        $data['listing_type'] = $data['proficiency_level'] === UserSkillListing::LEARNING
            ? UserSkillListing::TYPE_REQUEST
            : UserSkillListing::TYPE_OFFER;
        $data['status'] = UserSkillListing::STATUS_ACTIVE;

        if ($user->listings()->active()->count() >= (int) $this->settings->get('max_active_listings')) {
            throw ValidationException::withMessages(['status' => 'You have reached the active listing limit.']);
        }

        $user->listings()->create($data);

        return back()->with('success', 'Skill added to your profile.');
    }

    public function update(UserSkillRequest $request, UserSkill $userSkill)
    {
        $this->authorize('update', $userSkill);
        $level = $request->validated('proficiency_level');
        $userSkill->update([
            'proficiency_level' => $level,
            'listing_type' => $level === UserSkillListing::LEARNING
                ? UserSkillListing::TYPE_REQUEST
                : UserSkillListing::TYPE_OFFER,
        ]);

        return back()->with('success', 'Skill updated.');
    }

    public function destroy(UserSkill $userSkill)
    {
        $this->authorize('delete', $userSkill);
        if ($userSkill->exchanges()->exists()) {
            return back()->with('error', 'This skill listing has exchange history and cannot be removed.');
        }
        $userSkill->delete();

        return back()->with('success', 'Skill removed.');
    }
}
