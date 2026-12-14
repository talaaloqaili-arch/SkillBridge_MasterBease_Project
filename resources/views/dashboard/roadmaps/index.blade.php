@extends('layouts.dashboard')
@section('eyebrow', 'Learn with AI')
@section('title', 'AI Learning Roadmaps')
@section('subtitle', 'Generate an ordered, step-by-step plan for a skill and keep it on your dashboard.')

@section('content')
  <div class="cols-wide">
    <div class="panel">
      <div class="panel-head"><h3><i class="fa-solid fa-route"></i> My roadmaps ({{ $roadmaps->total() }})</h3></div>
      @forelse($roadmaps as $roadmap)
        <div class="list-item">
          <div class="ic" style="margin:0;width:40px;height:40px;font-size:16px"><i class="fa-solid fa-route"></i></div>
          <div class="grow">
            <a class="strong" href="{{ route('roadmaps.show', $roadmap) }}">{{ $roadmap->title }}</a>
            <small>
              {{ $roadmap->skill->name }}
              @if($roadmap->current_level && $roadmap->target_level)
                · {{ ucfirst($roadmap->current_level) }} to {{ ucfirst($roadmap->target_level) }}
              @endif
              @if($roadmap->duration_weeks) · {{ $roadmap->duration_weeks }} weeks @endif
              @if($roadmap->hours_per_week) · {{ $roadmap->hours_per_week }} hours/week @endif
              · {{ count($roadmap->steps ?? []) }} steps · {{ $roadmap->created_at->diffForHumans() }}
            </small>
          </div>
          <a class="b sm" href="{{ route('roadmaps.show', $roadmap) }}">Open</a>
        </div>
      @empty
        <x-empty icon="fa-map" title="No roadmaps yet">Pick a skill on the right and generate your first learning plan.</x-empty>
      @endforelse
      @if($roadmaps->hasPages()){{ $roadmaps->links() }}@endif
    </div>

    <form method="POST" action="{{ route('roadmaps.store') }}" class="panel stack" novalidate>
      @csrf
      @php($defaultTargetLevel = ['beginner' => 'intermediate', 'intermediate' => 'advanced', 'advanced' => 'expert'][old('level', 'beginner')] ?? 'intermediate')
      <div class="panel-head"><h3><i class="fa-solid fa-wand-magic-sparkles"></i> Generate a roadmap</h3></div>
      <div class="field">
        <label for="skill_id">Skill <span class="req">*</span></label>
        <x-skill-select id="skill_id" :categories="$categories" :selected="$wantedIds->first()" :highlight="$wantedIds->all()" />
        <span class="help">★ = on your “want to learn” list</span>
        <x-error name="skill_id" />
      </div>
      <div class="form-grid">
        <div class="field">
          <label for="level">Current level <span class="req">*</span></label>
          <select id="level" name="level" class="inp" required>
            @foreach(['beginner', 'intermediate', 'advanced'] as $l)<option value="{{ $l }}" @selected(old('level', 'beginner') === $l)>{{ ucfirst($l) }}</option>@endforeach
          </select>
          <x-error name="level" />
        </div>
        <div class="field">
          <label for="target_level">Target level <span class="req">*</span></label>
          <select id="target_level" name="target_level" class="inp" required>
            @foreach(['intermediate', 'advanced', 'expert'] as $l)<option value="{{ $l }}" @selected(old('target_level', $defaultTargetLevel) === $l)>{{ ucfirst($l) }}</option>@endforeach
          </select>
          <x-error name="target_level" />
        </div>
      </div>
      <div class="form-grid">
        <div class="field">
          <label for="hours_per_week">Study hours per week <span class="req">*</span></label>
          <input id="hours_per_week" name="hours_per_week" type="number" min="1" max="40" value="{{ old('hours_per_week', 5) }}" class="inp" required>
          <x-error name="hours_per_week" />
        </div>
        <div class="field">
          <label for="duration">Preferred duration <span class="req">*</span></label>
          <select id="duration" name="duration" class="inp" required>
            <option value="2-weeks" @selected(old('duration') === '2-weeks')>2 weeks</option>
            <option value="1-month" @selected(old('duration', '1-month') === '1-month')>1 month</option>
            <option value="2-months" @selected(old('duration') === '2-months')>2 months</option>
            <option value="3-months" @selected(old('duration') === '3-months')>3 months</option>
            <option value="custom" @selected(old('duration') === 'custom')>Custom</option>
          </select>
          <x-error name="duration" />
        </div>
      </div>
      <div class="field" id="custom-weeks-field" @if(old('duration') !== 'custom') hidden @endif>
        <label for="custom_weeks">Custom duration (weeks) <span class="req">*</span></label>
        <input id="custom_weeks" name="custom_weeks" type="number" min="1" max="52" value="{{ old('custom_weeks', 6) }}" class="inp">
        <x-error name="custom_weeks" />
      </div>
      <div class="field">
        <label for="goal">Main learning goal (optional)</label>
        <input id="goal" name="goal" class="inp" maxlength="300" value="{{ old('goal') }}" placeholder="e.g. Build my portfolio website">
        <x-error name="goal" />
      </div>
      <button class="b by" type="submit" data-loading-text="Generating…"><i class="fa-solid fa-wand-magic-sparkles"></i>Generate roadmap</button>
      <p class="xs mu">
        Provider: <b>{{ $driver === 'ollama' ? 'Ollama (local AI)' : 'Built-in template' }}</b>.
        @if($driver === 'ollama') If Ollama is unreachable, a template roadmap is created instead. @endif
      </p>
    </form>
  </div>
@endsection

@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      const duration = document.getElementById('duration');
      const customWeeks = document.getElementById('custom-weeks-field');
      const customInput = document.getElementById('custom_weeks');
      const currentLevel = document.getElementById('level');
      const targetLevel = document.getElementById('target_level');

      if (!duration || !customWeeks || !customInput || !currentLevel || !targetLevel) return;

      const updateCustomDuration = () => {
        const isCustom = duration.value === 'custom';
        customWeeks.hidden = !isCustom;
        customInput.required = isCustom;
      };

      duration.addEventListener('change', updateCustomDuration);
      updateCustomDuration();

      const levelOrder = { beginner: 1, intermediate: 2, advanced: 3, expert: 4 };
      const updateTargetLevels = () => {
        const currentOrder = levelOrder[currentLevel.value];
        const available = Array.from(targetLevel.options).filter((option) => levelOrder[option.value] > currentOrder);
        Array.from(targetLevel.options).forEach((option) => {
          option.disabled = levelOrder[option.value] <= currentOrder;
        });
        if (targetLevel.selectedOptions.length && targetLevel.selectedOptions[0].disabled) {
          targetLevel.value = available[0]?.value || '';
        }
      };

      currentLevel.addEventListener('change', updateTargetLevels);
      updateTargetLevels();
    });
  </script>
@endpush
