@extends('layouts.dashboard')
@section('eyebrow', 'Administration')
@section('title', 'Dashboard Statistics')
@section('subtitle', 'A live overview of the SkillBridge community.')

@section('content')
  @php
    $statusChartColors = [
      \App\Models\Exchange::PENDING => 'var(--y)',
      \App\Models\Exchange::ACTIVE => 'var(--blue)',
      \App\Models\Exchange::COMPLETED => 'var(--ok)',
      \App\Models\Exchange::CANCELLED => 'var(--bad)',
    ];
    $statusTotal = (int) $byStatus->sum();
    $statusSegments = [];
    $statusSegmentStart = 0;
    if ($statusTotal > 0) {
      foreach ($byStatus as $status => $count) {
        $count = (int) $count;
        if ($count < 1) continue;
        $statusSegmentEnd = $statusSegmentStart + ($count / $statusTotal * 100);
        $statusSegments[] = ($statusChartColors[$status] ?? 'var(--navy)')." {$statusSegmentStart}% {$statusSegmentEnd}%";
        $statusSegmentStart = $statusSegmentEnd;
      }
    }
    $statusChartBackground = $statusSegments
      ? 'conic-gradient('.implode(', ', $statusSegments).')'
      : 'conic-gradient(var(--bd) 0% 100%)';
    $maxTopSkillListings = max(1, (int) $topSkills->max('listings_count'));
  @endphp

  <div id="adminDashboard"
       data-initial-statuses='@json($byStatus)'
       data-initial-top-skills='@json($topSkills->map->only(["name", "listings_count"])->values())'>
    <div class="stats">
      <x-stat icon="fa-user-graduate" label="Students ({{ $stats['active_students'] }} active)" :value="$stats['students']" :href="route('admin.users.index')" data-stat-key="students" data-stat-label="Students" data-stat-active-key="active_students" />
      <x-stat icon="fa-layer-group" label="Categories" :value="$stats['categories']" :href="route('admin.categories.index')" data-stat-key="categories" data-stat-label="Categories" />
      <x-stat icon="fa-toolbox" label="Skills" :value="$stats['skills']" :href="route('admin.skills.index')" data-stat-key="skills" data-stat-label="Skills" />
      <x-stat icon="fa-bullhorn" label="Listings ({{ $stats['active_listings'] }} active)" :value="$stats['listings']" :href="route('admin.listings.index')" data-stat-key="listings" data-stat-label="Listings" data-stat-active-key="active_listings" />
      <x-stat icon="fa-right-left" label="Exchanges" :value="$stats['exchanges']" :href="route('admin.exchanges.index')" data-stat-key="exchanges" data-stat-label="Exchanges" />
      <x-stat icon="fa-calendar-days" label="Sessions" :value="$stats['sessions']" data-stat-key="sessions" data-stat-label="Sessions" />
      <x-stat icon="fa-star" label="Reviews (avg {{ $stats['avg_rating'] ?: '—' }})" :value="$stats['reviews']" data-stat-key="reviews" data-stat-label="Reviews" data-stat-average-key="avg_rating" />
      <x-stat icon="fa-flag" label="Pending reports" :value="$stats['pending_reports']" :href="route('admin.reports.index')" data-stat-key="pending_reports" data-stat-label="Pending reports" />
    </div>

    <div class="cols">
      <div class="panel">
        <div class="panel-head"><h3><i class="fa-solid fa-chart-pie"></i> Exchanges by status</h3></div>
        <div class="dashboard-chart-wrap">
          <div class="dashboard-status-fallback" data-dashboard-chart-fallback>
            <div class="dashboard-donut" style="background: {{ $statusChartBackground }}" role="img" aria-label="{{ $statusTotal }} exchanges">
              <div><strong>{{ $statusTotal }}</strong><span>Exchanges</span></div>
            </div>
            <ul class="dashboard-chart-legend">
              @foreach($byStatus as $status => $count)
                <li>
                  <span class="dashboard-chart-legend-dot" style="background: {{ $statusChartColors[$status] ?? 'var(--navy)' }}"></span>
                  <span>{{ ucfirst($status) }}</span>
                  <strong>{{ $count }}</strong>
                </li>
              @endforeach
            </ul>
          </div>
          <canvas id="dashboardStatuses" role="img" aria-label="Exchanges grouped by status" hidden></canvas>
        </div>
      </div>
      <div class="panel">
        <div class="panel-head"><h3><i class="fa-solid fa-fire"></i> Most listed skills</h3></div>
        <div class="dashboard-chart-wrap">
          <div class="dashboard-skill-fallback" data-dashboard-chart-fallback>
            @forelse($topSkills as $skill)
              <div class="dashboard-skill-row">
                <span class="dashboard-skill-name">{{ $skill->name }}</span>
                <span class="dashboard-skill-track"><span style="width: {{ round($skill->listings_count / $maxTopSkillListings * 100) }}%"></span></span>
                <strong>{{ $skill->listings_count }}</strong>
              </div>
            @empty
              <p class="mu small">No skills yet.</p>
            @endforelse
          </div>
          <canvas id="dashboardTopSkills" role="img" aria-label="Most listed skills by listing count" hidden></canvas>
        </div>
      </div>
    </div>

    <div class="cols mt">
      <div class="panel">
        <div class="panel-head"><h3><i class="fa-solid fa-user-plus"></i> Newest members</h3><a class="small link" href="{{ route('admin.users.index') }}">Manage users</a></div>
        <div id="dashboardUsers">
          @foreach($latestUsers as $user)
            <div class="list-item">
              <x-avatar :user="$user" />
              <div class="grow"><b class="truncate">{{ $user->name }}</b><small class="truncate">{{ $user->email }} · {{ $user->created_at->diffForHumans() }}</small></div>
              <x-badge :status="$user->role" />
            </div>
          @endforeach
        </div>
      </div>
      <div class="panel">
        <div class="panel-head"><h3><i class="fa-solid fa-right-left"></i> Latest exchanges</h3><a class="small link" href="{{ route('admin.exchanges.index') }}">All exchanges</a></div>
        <div id="dashboardExchanges">
          @forelse($latestExchanges as $exchange)
            <div class="list-item">
              <div class="grow"><b class="truncate">{{ $exchange->listing->title }}</b><small>{{ $exchange->requester->name }} → {{ $exchange->recipient->name }}</small></div>
              <x-badge :status="$exchange->status" />
            </div>
          @empty
            <p class="mu small">No exchanges yet.</p>
          @endforelse
        </div>
      </div>
    </div>
  </div>

  @push('scripts')
    <script src="{{ asset('js/admin/dashboard.js') }}?v={{ filemtime(public_path('js/admin/dashboard.js')) }}"></script>
  @endpush
@endsection
