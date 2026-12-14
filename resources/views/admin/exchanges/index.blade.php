@extends('layouts.dashboard')
@section('eyebrow', 'Administration')
@section('title', 'Manage Exchanges')
@section('subtitle', 'Every skill exchange on the platform.')

@section('content')
  <div id="exchangeManager"
       data-api-url="{{ url('/api/exchanges') }}"
       data-show-url="{{ route('admin.exchanges.show', '__EXCHANGE__') }}"
       data-current-page="{{ $exchanges->currentPage() }}">
    <div id="exchangesMessage" class="flash" role="status" aria-live="polite" hidden></div>
    <form class="toolbar" id="exchangeFilters" method="GET" action="{{ route('admin.exchanges.index') }}" role="search" data-no-loading>
      <label class="sr-only" for="exchangeSearch">Search exchanges</label>
      <input id="exchangeSearch" name="q" class="inp" value="{{ $filters['q'] ?? '' }}" placeholder="Search listing or participants…">
      <label class="sr-only" for="exchangeStatusFilter">Status</label>
      <select id="exchangeStatusFilter" class="inp" name="status">
        <option value="">All statuses</option>
        @foreach(\App\Models\Exchange::STATUSES as $status)
          <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>
        @endforeach
      </select>
      <button class="b by" type="submit">Filter</button>
    </form>

    <section class="panel" aria-labelledby="exchangesHeading">
      <div class="panel-head">
        <h3 id="exchangesHeading"><i class="fa-solid fa-right-left"></i> Skill exchanges</h3>
        <span id="exchangesCount" class="small mu">{{ $exchanges->total() }} exchanges</span>
      </div>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>#</th><th>Listing</th><th>Requester → Owner</th><th>Status</th><th>Sessions</th><th>Messages</th><th>Created</th><th class="sr-only">Actions</th></tr></thead>
          <tbody id="exchangesTable">
            @forelse($exchanges as $exchange)
              <tr>
                <td class="xs mu">{{ $exchange->id }}</td>
                <td>{{ $exchange->listing->title }}</td>
                <td>{{ $exchange->requester->name }} → {{ $exchange->recipient->name }}</td>
                <td>{{ ucfirst($exchange->status) }}</td>
                <td>{{ $exchange->sessions_count }}</td>
                <td>{{ $exchange->messages_count }}</td>
                <td>{{ $exchange->created_at->format('M j, Y') }}</td>
                <td><a class="b sm" href="{{ route('admin.exchanges.show', $exchange) }}">View</a></td>
              </tr>
            @empty
              <tr><td colspan="8" class="mu">No exchanges found.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <nav id="exchangesPagination" class="cluster mt" aria-label="Exchanges pagination">{{ $exchanges->links() }}</nav>
    </section>
  </div>

  @push('scripts')
    <script src="{{ asset('js/admin/exchanges.js') }}"></script>
  @endpush
@endsection
