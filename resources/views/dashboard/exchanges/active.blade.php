@extends('layouts.dashboard')
@section('eyebrow', 'Community')
@section('title', 'Active Exchanges')
@section('subtitle', 'Exchanges in progress, and your exchange history.')

@section('content')
  <div class="panel mb">
    <div class="panel-head"><h3><i class="fa-solid fa-right-left"></i> In progress ({{ $active->total() }})</h3></div>
    @forelse($active as $exchange)
      @include('dashboard.exchanges._row')
      @if($exchange->upcoming_count)
        <p class="xs mu" style="margin:-6px 0 8px 44px"><i class="fa-solid fa-calendar-check"></i> {{ $exchange->upcoming_count }} upcoming {{ \Illuminate\Support\Str::plural('session', $exchange->upcoming_count) }}</p>
      @endif
    @empty
      <x-empty icon="fa-handshake" title="No active exchanges">
        Accept a request or send one to get started.
        <x-slot:action><a class="b by" href="{{ route('exchanges.requests') }}">View requests</a></x-slot:action>
      </x-empty>
    @endforelse
    @if($active->hasPages()){{ $active->links() }}@endif
  </div>

  <div class="panel">
    <div class="panel-head"><h3><i class="fa-solid fa-clock-rotate-left"></i> History</h3></div>
    @forelse($history as $exchange)
      @include('dashboard.exchanges._row')
    @empty
      <p class="mu small">Completed, declined and cancelled exchanges will appear here.</p>
    @endforelse
    @if($history->hasPages()){{ $history->links() }}@endif
  </div>
@endsection
