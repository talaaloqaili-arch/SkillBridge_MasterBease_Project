@extends('layouts.dashboard')
@section('eyebrow', 'My skill listings')
@section('title', 'Listing availability')
@section('subtitle', 'Each listing has its own weekly availability. Edit a listing to change its schedule.')

@section('content')
  @php($days = \App\Models\UserSkillListing::DAYS)
  <div class="panel mb">
    <div class="panel-head">
      <h3><i class="fa-solid fa-calendar-week"></i> Weekly listing schedules</h3>
      <a class="b sm" href="{{ route('listings.create') }}"><i class="fa-solid fa-plus"></i>Add listing</a>
    </div>
    @if($slots->isEmpty())
      <x-empty icon="fa-clock" title="No listing schedules yet">Create a skill listing to choose when you are available for an exchange.</x-empty>
    @else
      <div class="week">
        @foreach($days as $i => $day)
          <div class="day">
            <h4>{{ $day }}</h4>
            @forelse($slots->get($i, collect()) as $slot)
              <div class="slot">
                <span>
                  <b>{{ $slot->title }}</b><br>
                  <span class="xs">{{ $slot->timeRange() }} · {{ $slot->timezone }}</span>
                </span>
                <a href="{{ route('listings.edit', $slot) }}" aria-label="Edit schedule for {{ $slot->title }}"><i class="fa-solid fa-pen"></i></a>
              </div>
            @empty
              <span class="xs mu">—</span>
            @endforelse
          </div>
        @endforeach
      </div>
    @endif
    @if($availability->hasPages()){{ $availability->links() }}@endif
  </div>
@endsection
