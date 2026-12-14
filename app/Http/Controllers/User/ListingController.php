<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListingRequest;
use App\Models\Category;
use App\Models\Exchange;
use App\Models\SkillListing;
use App\Models\UserSkillListing;
use App\Services\PlatformSettings;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** "My Skill Listings" — CRUD for the signed-in student's offers and requests. */
class ListingController extends Controller
{
    public function __construct(private PlatformSettings $settings) {}

    public function index(Request $request)
    {
        $listings = $request->user()->listings()->with('skill.category')
            ->withCount(['exchanges', 'exchanges as pending_count' => fn ($q) => $q->where('status', Exchange::PENDING)])
            ->latest()->paginate(10)->withQueryString();

        return view('dashboard.listings.index', compact('listings'));
    }

    public function create()
    {
        return $this->formPage(new UserSkillListing([
            'status' => UserSkillListing::STATUS_ACTIVE,
            'listing_type' => UserSkillListing::TYPE_OFFER,
            'proficiency_level' => 'intermediate',
            'day_of_week' => 1,
            'start_time' => '18:00',
            'end_time' => '20:00',
            'timezone' => 'Asia/Amman',
        ]));
    }

    public function store(ListingRequest $request)
    {
        $data = $request->validated();
        $data['proficiency_level'] ??= $data['listing_type'] === UserSkillListing::TYPE_REQUEST
            ? UserSkillListing::LEARNING
            : null;
        if ($data['status'] === UserSkillListing::STATUS_ACTIVE) {
            $this->ensureUnderLimit($request);
        }
        $request->user()->listings()->create($data);

        return redirect()->route('listings.mine')->with('success', 'Listing published.');
    }

    public function edit(SkillListing $listing)
    {
        $this->authorize('update', $listing);

        $listing->load('skill');

        return $this->formPage($listing);
    }

    public function update(ListingRequest $request, SkillListing $listing)
    {
        $this->authorize('update', $listing);
        $data = $request->validated();
        $data['proficiency_level'] ??= $data['listing_type'] === UserSkillListing::TYPE_REQUEST
            ? UserSkillListing::LEARNING
            : null;
        if ($data['status'] === UserSkillListing::STATUS_ACTIVE && ! $listing->isActive()) {
            $this->ensureUnderLimit($request);
        }
        $listing->update($data);

        return redirect()->route('listings.mine')->with('success', 'Listing updated.');
    }

    public function toggle(Request $request, SkillListing $listing)
    {
        $this->authorize('update', $listing);
        if (! $listing->isActive()) {
            $this->ensureUnderLimit($request);
        }
        $listing->update(['status' => $listing->isActive() ? UserSkillListing::STATUS_INACTIVE : UserSkillListing::STATUS_ACTIVE]);

        return back()->with('success', 'Listing '.($listing->isActive() ? 'activated' : 'deactivated').'.');
    }

    public function destroy(SkillListing $listing)
    {
        $this->authorize('delete', $listing);

        // Deleting cascades to exchange history, so block it while exchanges are in progress.
        if ($listing->exchanges()->exists()) {
            return back()->with('error', 'This listing has exchange history and cannot be removed. Deactivate it instead.');
        }
        $listing->delete();

        return back()->with('success', 'Listing deleted.');
    }

    private function categories()
    {
        return Category::with(['skills' => fn ($q) => $q->orderBy('name')])->orderBy('name')->get();
    }

    private function formPage(UserSkillListing $listing)
    {
        $categories = $this->categories();

        return view('dashboard.listings.form', compact('listing', 'categories'));
    }

    private function ensureUnderLimit(Request $request): void
    {
        $max = (int) $this->settings->get('max_active_listings');
        if ($request->user()->listings()->active()->count() >= $max) {
            throw ValidationException::withMessages(['status' => "You can have at most {$max} active listings."]);
        }
    }
}
