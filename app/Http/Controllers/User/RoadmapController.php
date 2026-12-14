<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\RoadmapRequest;
use App\Models\AiRoadmap;
use App\Models\Category;
use App\Models\Skill;
use App\Services\Ai\RoadmapService;
use Illuminate\Http\Request;

class RoadmapController extends Controller
{
    public function index(Request $request)
    {
        $roadmaps = $request->user()->roadmaps()->with('skill')->latest()->paginate(10)->withQueryString();
        $categories = Category::with(['skills' => fn ($q) => $q->orderBy('name')])->orderBy('name')->get();
        $wantedIds = $request->user()->wantedSkills()->pluck('skills.id');

        return view('dashboard.roadmaps.index', [
            'roadmaps' => $roadmaps,
            'categories' => $categories,
            'wantedIds' => $wantedIds,
            'driver' => config('services.ai.roadmap_driver'),
        ]);
    }

    public function store(RoadmapRequest $request, RoadmapService $service)
    {
        $data = $request->validated();
        $targetLevels = [
            'beginner' => 'intermediate',
            'intermediate' => 'advanced',
            'advanced' => 'expert',
        ];
        $durationWeeks = [
            '2-weeks' => 2,
            '1-month' => 4,
            '2-months' => 8,
            '3-months' => 12,
        ];
        $weeks = match ($data['duration'] ?? null) {
            'custom' => (int) $data['custom_weeks'],
            '2-weeks', '1-month', '2-months', '3-months' => $durationWeeks[$data['duration']],
            default => (int) ($data['weeks'] ?? 6),
        };
        $currentLevel = $data['level'];
        $targetLevel = $data['target_level'] ?? $targetLevels[$currentLevel];

        $roadmap = $service->create(
            $request->user(),
            Skill::findOrFail($data['skill_id']),
            $currentLevel,
            $targetLevel,
            $weeks,
            (int) ($data['hours_per_week'] ?? 5),
            $data['goal'] ?? null,
        );

        return redirect()->route('roadmaps.show', $roadmap)->with('success', 'Your learning roadmap is ready.');
    }

    public function show(AiRoadmap $roadmap)
    {
        $this->authorize('view', $roadmap);

        $roadmap->load('skill.category');

        return view('dashboard.roadmaps.show', compact('roadmap'));
    }

    public function destroy(AiRoadmap $roadmap)
    {
        $this->authorize('delete', $roadmap);
        $roadmap->delete();

        return redirect()->route('roadmaps.index')->with('success', 'Roadmap deleted.');
    }
}
