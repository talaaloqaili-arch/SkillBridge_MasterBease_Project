@extends('layouts.dashboard')
@section('eyebrow', 'My skills')
@section('title', $wanted ? 'Skills I Want to Learn' : 'My Skills')
@section('subtitle', $wanted
    ? 'Tell the community what you are curious about. We use this list to recommend students who can teach you.'
    : 'Skills you can teach, with your honest proficiency level.')

@section('content')
  @php($levels = \App\Models\UserSkill::KNOWN_LEVELS)
  <div class="cols-wide">
    <div class="panel">
      <div class="panel-head"><h3><i class="fa-solid {{ $wanted ? 'fa-graduation-cap' : 'fa-toolbox' }}"></i> {{ $wanted ? 'Learning wishlist' : 'Skills I teach' }} ({{ $items->total() }})</h3></div>
      @forelse($items as $item)
        <div class="list-item">
          <div class="ic" style="margin:0;width:40px;height:40px;font-size:16px"><i class="fa-solid {{ $item->skill->category->icon() }}"></i></div>
          <div class="grow">
            <b>{{ $item->skill->name }}</b>
            <small>{{ $item->skill->category->name }} · {{ $item->title }} · {{ $item->dayName() }} {{ $item->timeRange() }}</small>
          </div>
          @unless($wanted)
            <form method="POST" action="{{ route('my-skills.update', $item) }}" class="cluster" data-no-loading>
              @csrf @method('PUT')
              <label class="sr-only" for="lvl-{{ $item->id }}">Proficiency for {{ $item->skill->name }}</label>
              <select id="lvl-{{ $item->id }}" name="proficiency_level" class="inp" style="width:auto;padding:7px 10px;font-size:13px" data-autosubmit>
                @foreach($levels as $level)
                  <option value="{{ $level }}" @selected($item->proficiency_level === $level)>{{ ucfirst($level) }}</option>
                @endforeach
              </select>
            </form>
          @else
            <form method="POST" action="{{ route('my-skills.update', $item) }}" data-confirm="Move {{ $item->skill->name }} to the skills you can teach (as a beginner)?" data-confirm-label="Move">
              @csrf @method('PUT')
              <input type="hidden" name="proficiency_level" value="beginner">
              <button class="b sm" type="submit" title="I learned it!"><i class="fa-solid fa-check"></i>Learned</button>
            </form>
          @endunless
          <form method="POST" action="{{ route('my-skills.destroy', $item) }}" data-confirm="Remove {{ $item->skill->name }} from your profile?" data-confirm-label="Remove" data-danger>
            @csrf @method('DELETE')
            <button class="b sm b-danger" type="submit" aria-label="Remove {{ $item->skill->name }}"><i class="fa-solid fa-trash"></i></button>
          </form>
        </div>
      @empty
        <x-empty :icon="$wanted ? 'fa-graduation-cap' : 'fa-toolbox'" :title="$wanted ? 'Your learning wishlist is empty' : 'No skills yet'">
          {{ $wanted ? 'Add the first skill you would like to learn from a peer.' : 'Add a skill you can help another student with — small skills count too!' }}
        </x-empty>
      @endforelse
      @if($items->hasPages()){{ $items->links() }}@endif
    </div>

    <form method="POST" action="{{ route('my-skills.store') }}" class="panel stack" novalidate>
      @csrf
      <div class="panel-head"><h3><i class="fa-solid fa-plus"></i> Add a skill</h3></div>
      <div class="field">
        <label for="cat-filter">Category</label>
        <select id="cat-filter" class="inp" data-skill-filter="#skill_id">
          <option value="">All categories</option>
          @foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
        </select>
      </div>
      <div class="field">
        <label for="skill_id">Skill <span class="req">*</span></label>
        <x-skill-select id="skill_id" :categories="$categories" />
        <x-error name="skill_id" />
      </div>
      <div class="field">
        <label for="title">Listing title <span class="req">*</span></label>
        <input id="title" name="title" value="{{ old('title') }}" class="inp" required minlength="5" maxlength="255">
        <x-error name="title" />
      </div>
      <div class="field">
        <label for="description">Description</label>
        <textarea id="description" name="description" class="inp" rows="3" maxlength="3000">{{ old('description') }}</textarea>
        <x-error name="description" />
      </div>
      @if($wanted)
        <input type="hidden" name="proficiency_level" value="learning">
      @else
        <div class="field">
          <label for="proficiency_level">Proficiency level <span class="req">*</span></label>
          <select id="proficiency_level" name="proficiency_level" @class(['inp', 'is-invalid' => $errors->has('proficiency_level')]) required>
            @foreach($levels as $level)<option value="{{ $level }}" @selected(old('proficiency_level', 'intermediate') === $level)>{{ ucfirst($level) }}</option>@endforeach
          </select>
          <x-error name="proficiency_level" />
        </div>
      @endif
      <div class="field">
        <span class="label">Weekly availability <span class="req">*</span></span>
        @include('dashboard.listings._schedule-fields')
      </div>
      <p class="help xs mu">Can't find a skill? Administrators maintain the catalog — <a class="link" href="{{ route('explore.skills') }}">browse all skills</a>.</p>
      <x-error name="status" />
      <button class="b by" type="submit" data-loading-text="Adding…"><i class="fa-solid fa-plus"></i>Add skill listing</button>
    </form>
  </div>
@endsection
