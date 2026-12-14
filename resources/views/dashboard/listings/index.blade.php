@extends('layouts.dashboard')
@section('eyebrow', 'My skills')
@section('title', 'My Skill Listings')
@section('subtitle', 'Publish offers (skills you teach) and requests (skills you are looking for).')
@section('actions')
  <a class="b by" href="{{ route('listings.create') }}"><i class="fa-solid fa-plus"></i>New listing</a>
@endsection

@section('content')
  @if($listings->isEmpty())
    <x-empty icon="fa-bullhorn" title="You have no listings yet">
      Create an offer to teach a skill, or a request to find someone who can teach you.
      <x-slot:action><a class="b by" href="{{ route('listings.create') }}"><i class="fa-solid fa-plus"></i>Create your first listing</a></x-slot:action>
    </x-empty>
  @else
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr><th>Listing</th><th>Type</th><th>Status</th><th>Exchanges</th><th>Updated</th><th class="sr-only">Actions</th></tr>
        </thead>
        <tbody>
          @foreach($listings as $listing)
            <tr>
              <td style="min-width:220px">
                <a class="strong" href="{{ route('listings.show', $listing) }}">{{ $listing->title }}</a><br>
                <span class="xs mu">{{ $listing->skill->name }} · {{ $listing->skill->category->name }}</span>
              </td>
              <td><x-badge :status="$listing->listing_type" /></td>
              <td><x-badge :status="$listing->status" /></td>
              <td>
                {{ $listing->exchanges_count }}
                @if($listing->pending_count)<a class="badge badge-yellow" href="{{ route('exchanges.requests') }}">{{ $listing->pending_count }} pending</a>@endif
              </td>
              <td class="xs mu">{{ $listing->updated_at->diffForHumans() }}</td>
              <td>
                <div class="actions">
                  <form method="POST" action="{{ route('listings.toggle', $listing) }}" data-no-loading>
                    @csrf @method('PATCH')
                    <button class="b sm" type="submit">{{ $listing->isActive() ? 'Deactivate' : 'Activate' }}</button>
                  </form>
                  <a class="b sm" href="{{ route('listings.edit', $listing) }}" aria-label="Edit {{ $listing->title }}"><i class="fa-solid fa-pen"></i></a>
                  <form method="POST" action="{{ route('listings.destroy', $listing) }}" data-confirm="Delete “{{ $listing->title }}”? Its completed exchange history will be removed too." data-confirm-title="Delete listing" data-confirm-label="Delete" data-danger>
                    @csrf @method('DELETE')
                    <button class="b sm b-danger" type="submit" aria-label="Delete {{ $listing->title }}"><i class="fa-solid fa-trash"></i></button>
                  </form>
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @if($listings->hasPages()){{ $listings->links() }}@endif
  @endif
@endsection
