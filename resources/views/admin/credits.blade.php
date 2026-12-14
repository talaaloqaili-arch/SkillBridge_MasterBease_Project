@extends('layouts.dashboard')
@section('eyebrow', 'Administration')
@section('title', 'Credit Requests')
@section('subtitle', 'Review teaching-session credit requests from students.')

@section('content')
  <div id="creditManager"
       data-api-url="{{ url('/api/credit-requests') }}"
       data-current-page="{{ $requests->currentPage() }}">
    <div id="creditsMessage" class="flash" role="status" aria-live="polite" hidden></div>
    <div class="toolbar">
      <label class="sr-only" for="creditStatusFilter">Filter credit requests by status</label>
      <select id="creditStatusFilter" class="inp">
        @foreach(\App\Models\CreditRequest::STATUSES as $filterStatus)
          <option value="{{ $filterStatus }}" @selected($status === $filterStatus)>{{ ucfirst($filterStatus) }}</option>
        @endforeach
      </select>
      <span id="creditsCount" class="small mu">{{ $requests->total() }} requests</span>
    </div>
    <div id="creditsList">
      @forelse($requests as $creditRequest)
        @php($session = $creditRequest->session)
        @php($exchange = $session?->exchange)
        <article class="panel mb">
          <div class="panel-head"><h3><i class="fa-solid fa-coins"></i> +1 credit · {{ $creditRequest->user?->name ?? 'Unknown user' }}</h3><x-badge :status="$creditRequest->status" /></div>
          <p class="small mu mb">{{ $creditRequest->user?->email ?? '' }} · Requested {{ $creditRequest->created_at->format('M j, Y H:i') }}</p>

          @if($session)
            <div class="wants mb">
              {{ $session->skill?->name ?? 'General session' }} · {{ $session->scheduled_at?->format('M j, Y H:i') ?? '' }}
              @if($exchange)
                · {{ $exchange->requester?->name ?? 'Unknown' }} ↔ {{ $exchange->recipient?->name ?? 'Unknown' }}
                · {{ $exchange->listing?->title ?? 'Listing unavailable' }}
              @endif
            </div>
          @else
            <div class="flash flash-warn">The related session no longer exists. This request cannot be approved.</div>
          @endif

          @if($creditRequest->status === \App\Models\CreditRequest::PENDING && $session)
            <form method="POST" action="{{ route('admin.credits.update', $creditRequest) }}" class="cluster mt" data-credit-request-id="{{ $creditRequest->id }}">
              @csrf @method('PATCH')
              <textarea name="review_note" class="inp" rows="2" maxlength="1000" placeholder="Optional review note" aria-label="Review note"></textarea>
              <button class="b by sm" type="submit" name="decision" value="{{ \App\Models\CreditRequest::APPROVED }}">Approve +1 credit</button>
              <button class="b b-danger sm" type="submit" name="decision" value="{{ \App\Models\CreditRequest::REJECTED }}">Reject</button>
            </form>
          @elseif($creditRequest->reviewer)
            <p class="small mu">Reviewed by {{ $creditRequest->reviewer->name }} · {{ $creditRequest->reviewed_at?->format('M j, Y H:i') ?? '' }}</p>
            @if($creditRequest->review_note)<p class="small mt">{{ $creditRequest->review_note }}</p>@endif
          @endif
        </article>
      @empty
        <x-empty icon="fa-coins" title="No {{ $status }} credit requests">There are no requests to review here.</x-empty>
      @endforelse
    </div>
    <nav id="creditsPagination" class="cluster mt" aria-label="Credit request pagination">{{ $requests->links() }}</nav>
  </div>

  @push('scripts')
    <script src="{{ asset('js/admin/credits.js') }}"></script>
  @endpush
@endsection
