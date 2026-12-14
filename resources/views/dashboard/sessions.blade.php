@extends('layouts.dashboard')
@section('eyebrow', 'Community')
@section('title', 'Exchange Sessions')
@section('subtitle', 'Track session requests, accepted meetings and your session history.')

@section('content')
  @php($me = auth()->user())
  <div class="panel mb">
    <div class="panel-head"><h3><i class="fa-solid fa-coins"></i> Your credits</h3><span class="badge badge-yellow">{{ $creditBalance }} {{ \Illuminate\Support\Str::plural('credit', $creditBalance) }}</span></div>
    <p class="small mu">A learning credit is charged when you request a session and returned if it is declined or cancelled. Teaching earns 1 credit after admin approval; credits never expire. @if($pendingCreditRequests) Your {{ $pendingCreditRequests }} pending teaching {{ \Illuminate\Support\Str::plural('credit', $pendingCreditRequests) }} {{ $pendingCreditRequests === 1 ? 'is' : 'are' }} already included in your balance. @endif</p>
  </div>
  <div class="cols-wide">
    <div class="stack">
      <div class="panel">
        <div class="panel-head"><h3><i class="fa-solid fa-calendar-check"></i> Upcoming ({{ $upcoming->total() }})</h3></div>
        @forelse($upcoming as $session)
          @php($partner = $session->exchange->otherParticipant($me))
          <div class="list-item">
            <div class="ic" style="margin:0;width:48px;height:48px;font-size:13px;font-weight:800;line-height:1.1;text-align:center">{{ $session->scheduled_at->format('M') }}<br>{{ $session->scheduled_at->format('d') }}</div>
            <div class="grow">
              <b class="truncate">{{ $session->skill?->name ?? $session->exchange->listing->title }}</b>
              <small>with {{ $partner->name }} · {{ $session->scheduled_at->format('D H:i') }} ({{ $session->scheduled_at->diffForHumans() }}) · {{ $session->duration_minutes }} min</small>
              @if($session->teacher_id)
                <small>{{ $session->teacher_id === $me->id ? 'Teaching' : 'Learning' }}</small>
              @endif
            </div>
            <x-badge :status="$session->status" />
            @if($session->meeting_link)
              <a class="b by sm" href="{{ $session->meeting_link }}" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-video"></i>Join</a>
            @endif
            <a class="b sm" href="{{ route('exchanges.show', $session->exchange_id) }}#sessions">Manage</a>
          </div>
        @empty
          <x-empty icon="fa-calendar-plus" title="No upcoming sessions">Open an active exchange to schedule a session.</x-empty>
        @endforelse
        @if($upcoming->hasPages()){{ $upcoming->links() }}@endif
      </div>

      <div class="panel">
        <div class="panel-head"><h3><i class="fa-solid fa-clock-rotate-left"></i> Past, declined &amp; cancelled</h3></div>
        @forelse($past as $session)
          <div class="list-item">
            <div class="grow">
              <b class="truncate">{{ $session->skill?->name ?? $session->exchange->listing->title }}</b>
              <small>with {{ $session->exchange->otherParticipant($me)->name }} · {{ $session->scheduled_at->format('M j, Y H:i') }}</small>
              @if($session->status === \App\Models\ExchangeSession::PENDING && $session->scheduled_at->isPast())
                <small class="mu">The proposed time passed before a decision was made.</small>
              @endif
              @if($session->teacher_id === $me->id && $session->status === \App\Models\ExchangeSession::COMPLETED)
                @if(!$session->creditRequest)
                  <form method="POST" action="{{ route('sessions.credits.store', $session) }}" class="mt">
                    @csrf
                    <button class="b by sm" type="submit"><i class="fa-solid fa-coins"></i>Request teaching credit</button>
                  </form>
                @else
                  <small>Teaching credit: {{ $session->creditRequest->status }}</small>
                @endif
              @endif
            </div>
            <x-badge :status="$session->status" />
          </div>
        @empty
          <p class="mu small">Nothing here yet.</p>
        @endforelse
        @if($past->hasPages()){{ $past->links() }}@endif
      </div>
    </div>

    <div class="panel">
      <div class="panel-head"><h3><i class="fa-solid fa-calendar-plus"></i> Schedule a session</h3></div>
      @forelse($activeExchanges as $exchange)
        <div class="list-item">
          <div class="grow"><b class="truncate">{{ $exchange->listing->title }}</b><small>with {{ $exchange->otherParticipant($me)->name }}</small></div>
          <a class="b by sm" href="{{ route('exchanges.show', $exchange) }}#sessions">Schedule</a>
        </div>
      @empty
        <p class="mu small">You need an active exchange to schedule sessions. <a class="link" href="{{ route('exchanges.requests') }}">Check your requests</a>.</p>
      @endforelse
      @if($activeExchanges->hasPages()){{ $activeExchanges->links() }}@endif
    </div>
  </div>
@endsection
