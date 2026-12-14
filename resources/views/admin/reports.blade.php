@extends('layouts.dashboard')
@section('eyebrow', 'Administration')
@section('title', 'Reports & Analytics')
@section('subtitle', 'A data-led view of student growth, skills and exchange activity.')

@section('content')
  <section id="reportAnalytics" data-api-url="{{ route('admin.reports.analytics') }}" aria-busy="true">
    <div id="analyticsMessage" class="flash" role="status" aria-live="polite" hidden></div>
    <div class="analytics-toolbar panel">
      <div>
        <strong>Platform overview</strong>
        <p class="small mu">Summary totals are all-time. Select a range for trend charts.</p>
      </div>
      <label class="analytics-period">
        <span class="small strong">Trend period</span>
        <select id="analyticsPeriod" class="inp">
          <option value="30d">Last 30 days</option>
          <option value="90d">Last 90 days</option>
          <option value="12m" selected>Last 12 months</option>
        </select>
      </label>
    </div>

    <div class="analytics-summary" aria-label="Platform summary">
      <article class="analytics-stat panel">
        <span class="analytics-stat-icon"><i class="fa-solid fa-user-group" aria-hidden="true"></i></span>
        <div><span>Total users</span><strong data-summary="total_users">—</strong><small>Student accounts</small></div>
      </article>
      <article class="analytics-stat panel">
        <span class="analytics-stat-icon"><i class="fa-solid fa-lightbulb" aria-hidden="true"></i></span>
        <div><span>Total skills</span><strong data-summary="total_skills">—</strong><small>Across all categories</small></div>
      </article>
      <article class="analytics-stat panel">
        <span class="analytics-stat-icon"><i class="fa-solid fa-right-left" aria-hidden="true"></i></span>
        <div><span>Total exchanges</span><strong data-summary="total_exchanges">—</strong><small>All statuses</small></div>
      </article>
      <article class="analytics-stat panel">
        <span class="analytics-stat-icon analytics-stat-icon--success"><i class="fa-solid fa-circle-check" aria-hidden="true"></i></span>
        <div><span>Completed</span><strong data-summary="completed_exchanges">—</strong><small>Exchanges completed</small></div>
      </article>
      <article class="analytics-stat panel">
        <span class="analytics-stat-icon analytics-stat-icon--pending"><i class="fa-solid fa-hourglass-half" aria-hidden="true"></i></span>
        <div><span>Pending</span><strong data-summary="pending_exchanges">—</strong><small>Awaiting a response</small></div>
      </article>
    </div>

    <div class="analytics-grid">
      <article class="analytics-card panel">
        <header class="analytics-card-head">
          <div><h2>Student growth</h2><p>New registrations compared with the previous period</p></div>
          <i class="fa-solid fa-arrow-trend-up" aria-hidden="true"></i>
        </header>
        <div class="analytics-chart-wrap">
          <p class="analytics-chart-loading" data-chart-loading role="status">Loading chart…</p>
          <p class="analytics-chart-empty" data-chart-empty hidden></p>
          <canvas data-chart="user-growth" role="img" aria-label="New student accounts over time" hidden></canvas>
        </div>
      </article>

      <article class="analytics-card panel">
        <header class="analytics-card-head">
          <div><h2>Most offered skills</h2><p>Active offers by distinct student</p></div>
          <i class="fa-solid fa-ranking-star" aria-hidden="true"></i>
        </header>
        <div class="analytics-chart-wrap">
          <p class="analytics-chart-loading" data-chart-loading role="status">Loading chart…</p>
          <p class="analytics-chart-empty" data-chart-empty hidden></p>
          <canvas data-chart="popular-skills" role="img" aria-label="Most offered skills" hidden></canvas>
        </div>
      </article>

      <article class="analytics-card panel">
        <header class="analytics-card-head">
          <div><h2>Skill offers by category</h2><p>Active student listings</p></div>
          <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
        </header>
        <div class="analytics-chart-wrap">
          <p class="analytics-chart-loading" data-chart-loading role="status">Loading chart…</p>
          <p class="analytics-chart-empty" data-chart-empty hidden></p>
          <canvas data-chart="category-listings" role="img" aria-label="Skill offers by category" hidden></canvas>
        </div>
      </article>

      <article class="analytics-card panel">
        <header class="analytics-card-head">
          <div><h2>Exchange status</h2><p>All exchanges on the platform</p></div>
          <i class="fa-solid fa-chart-pie" aria-hidden="true"></i>
        </header>
        <div class="analytics-chart-wrap">
          <p class="analytics-chart-loading" data-chart-loading role="status">Loading chart…</p>
          <p class="analytics-chart-empty" data-chart-empty hidden></p>
          <canvas data-chart="exchange-status" role="img" aria-label="Exchanges by status" hidden></canvas>
        </div>
      </article>

      <article class="analytics-card panel">
        <header class="analytics-card-head">
          <div><h2>Exchange activity</h2><p>Created and completed exchanges over time</p></div>
          <i class="fa-solid fa-arrow-right-arrow-left" aria-hidden="true"></i>
        </header>
        <div class="analytics-chart-wrap">
          <p class="analytics-chart-loading" data-chart-loading role="status">Loading chart…</p>
          <p class="analytics-chart-empty" data-chart-empty hidden></p>
          <canvas data-chart="exchange-activity" role="img" aria-label="Created and completed exchanges over time" hidden></canvas>
        </div>
      </article>

      <article class="analytics-card panel">
        <header class="analytics-card-head">
          <div><h2>Student account activity</h2><p>Active versus inactive accounts</p></div>
          <i class="fa-solid fa-user-check" aria-hidden="true"></i>
        </header>
        <div class="analytics-chart-wrap">
          <p class="analytics-chart-loading" data-chart-loading role="status">Loading chart…</p>
          <p class="analytics-chart-empty" data-chart-empty hidden></p>
          <canvas data-chart="user-activity" role="img" aria-label="Active and inactive student accounts" hidden></canvas>
        </div>
      </article>

      <article class="analytics-card panel analytics-card--wide">
        <header class="analytics-card-head">
          <div><h2>Student participation</h2><p>Distinct students involved in exchanges created during the selected period</p></div>
          <i class="fa-solid fa-people-arrows-left-right" aria-hidden="true"></i>
        </header>
        <div class="analytics-chart-wrap">
          <p class="analytics-chart-loading" data-chart-loading role="status">Loading chart…</p>
          <p class="analytics-chart-empty" data-chart-empty hidden></p>
          <canvas data-chart="student-participation" role="img" aria-label="Student participation in exchanges over time" hidden></canvas>
        </div>
      </article>
    </div>
  </section>

  <section class="analytics-reports">
    <div class="analytics-section-head">
      <div>
        <span class="tag">Moderation</span>
        <h2>Community reports</h2>
        <p class="mu">Review and manage content reported by the community.</p>
      </div>
    </div>
  @php
    $current = $filters['status'] ?? 'pending';
  @endphp
  <div id="reportManager" data-api-url="{{ url('/api/reports') }}" data-current-page="{{ $reports->currentPage() }}">
    <div id="reportsMessage" class="flash" role="status" aria-live="polite" hidden></div>
    <div class="toolbar">
      <label class="sr-only" for="reportStatusFilter">Filter reports by status</label>
      <select id="reportStatusFilter" class="inp">
        @foreach(\App\Models\Report::STATUSES as $status)
          <option value="{{ $status }}" @selected($current === $status)>{{ ucfirst($status) }}</option>
        @endforeach
      </select>
      <span id="reportsCount" class="small mu">{{ $reports->total() }} reports</span>
    </div>
    <div id="reportsList">
      @forelse($reports as $report)
        @php
          $target = $report->reportable;
          $targetDescription = match (true) {
            $target instanceof \App\Models\User => $target->name.' ('.$target->email.') — '.($target->is_active ? 'active' : 'suspended'),
            $target instanceof \App\Models\UserSkillListing => $target->title.' by '.($target->user?->name ?? 'Unknown user'),
            $target instanceof \App\Models\Message => 'Message by '.($target->sender?->name ?? 'Unknown user').': '.\Illuminate\Support\Str::limit($target->message, 300),
            $target instanceof \App\Models\Review => 'Review by '.($target->reviewer?->name ?? 'Unknown user').' ('.$target->rating.'/5): '.\Illuminate\Support\Str::limit($target->comment ?? '', 300),
            default => null,
          };
        @endphp
        <article class="panel mb">
          <div class="panel-head"><h3><i class="fa-solid fa-flag"></i> {{ ucfirst($report->reason) }} — {{ ucfirst($report->reportable_type) }} #{{ $report->reportable_id }}</h3><x-badge :status="$report->status" /></div>
          <p class="small mu mb">Reported by <b>{{ $report->reporter?->name ?? 'Unknown user' }}</b> · {{ $report->created_at->format('M j, Y H:i') }}</p>
          @if($report->description)<p class="small break mb">{{ $report->description }}</p>@endif
          <div class="wants mb break">{{ $targetDescription ?? 'The reported content has already been deleted.' }}</div>
          <form method="POST" action="{{ route('admin.reports.update', $report) }}" class="cluster" data-report-id="{{ $report->id }}">
            @csrf @method('PUT')
            <label class="sr-only" for="report-status-{{ $report->id }}">Status</label>
            <select id="report-status-{{ $report->id }}" name="status" class="inp">
              @foreach(\App\Models\Report::STATUSES as $status)
                <option value="{{ $status }}" @selected($report->status === $status)>{{ ucfirst($status) }}</option>
              @endforeach
            </select>
            @if($target)
              <label class="check small"><input type="checkbox" name="suspend" value="1"> Suspend the content owner</label>
            @endif
            <button class="b by sm" type="submit">Save</button>
          </form>
        </article>
      @empty
        <x-empty icon="fa-shield-halved" title="No {{ $current }} reports">Nothing needs your attention here.</x-empty>
      @endforelse
    </div>
    <nav id="reportsPagination" class="cluster mt" aria-label="Reports pagination">{{ $reports->links() }}</nav>
  </div>
  </section>

  @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="{{ asset('js/admin/reports.js') }}?v={{ filemtime(public_path('js/admin/reports.js')) }}"></script>
  @endpush
@endsection
