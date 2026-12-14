@extends('layouts.dashboard')
@section('eyebrow', 'Community')
@section('title', 'Exchange Requests')
@section('subtitle', 'Pending requests you have received and sent.')

@section('content')
  <div class="panel mb">
    <div class="panel-head"><h3><i class="fa-solid fa-inbox"></i> Received ({{ $incoming->total() }})</h3></div>
    @forelse($incoming as $exchange)
      @include('dashboard.exchanges._row', ['actions' => true, 'showMessage' => true])
    @empty
      <x-empty icon="fa-envelope-open" title="No requests waiting for you">
        Requests for your listings will show up here. <a class="link" href="{{ route('listings.mine') }}">Manage your listings</a>.
      </x-empty>
    @endforelse
    @if($incoming->hasPages()){{ $incoming->links() }}@endif
  </div>

  <div class="panel">
    <div class="panel-head"><h3><i class="fa-solid fa-paper-plane"></i> Sent ({{ $outgoing->total() }})</h3></div>
    @forelse($outgoing as $exchange)
      @include('dashboard.exchanges._row', ['showMessage' => true])
    @empty
      <x-empty icon="fa-paper-plane" title="You haven't sent any requests">
        <x-slot:action><a class="b by" href="{{ route('listings.browse') }}">Browse listings</a></x-slot:action>
      </x-empty>
    @endforelse
    @if($outgoing->hasPages()){{ $outgoing->links() }}@endif
  </div>
@endsection
