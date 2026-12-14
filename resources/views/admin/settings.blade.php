@extends('layouts.dashboard')
@section('eyebrow', 'Administration')
@section('title', 'Platform Settings')
@section('subtitle', 'Site-wide options. Changes apply immediately.')

@section('content')
  @php
    $registrationEnabled = (bool) old('allow_registration', $settings['allow_registration']);
    $settingsSiteName = old('site_name', $settings['site_name']);
    $settingsTagline = old('tagline', $settings['tagline']);
    $settingsListingLimit = old('max_active_listings', $settings['max_active_listings']);
    $announcementEnabled = filled(old('announcement', $settings['announcement']));
  @endphp
  <div id="settingsManager" data-api-url="{{ url('/api/settings') }}">
  <div id="settingsMessage" class="flash" role="status" aria-live="polite" hidden></div>
  <div class="cols-wide admin-settings-layout">
  <form method="POST" action="{{ route('admin.settings.update') }}" id="settingsForm" class="panel stack" novalidate>
    @csrf @method('PUT')
    <div class="form-grid">
      <div class="field">
        <label for="site_name">Site name <span class="req">*</span></label>
        <input id="site_name" name="site_name" value="{{ old('site_name', $settings['site_name']) }}" required maxlength="60" @class(['inp', 'is-invalid' => $errors->has('site_name')])>
        <x-error name="site_name" />
      </div>
      <div class="field">
        <label for="contact_email">Contact e-mail <span class="req">*</span></label>
        <input id="contact_email" name="contact_email" type="email" value="{{ old('contact_email', $settings['contact_email']) }}" required @class(['inp', 'is-invalid' => $errors->has('contact_email')])>
        <x-error name="contact_email" />
      </div>
      <div class="field full">
        <label for="tagline">Tagline <span class="req">*</span></label>
        <input id="tagline" name="tagline" value="{{ old('tagline', $settings['tagline']) }}" required maxlength="150" @class(['inp', 'is-invalid' => $errors->has('tagline')])>
        <x-error name="tagline" />
      </div>
      <div class="field">
        <label for="max_active_listings">Max active listings per student <span class="req">*</span></label>
        <input id="max_active_listings" name="max_active_listings" type="number" min="1" max="100" value="{{ old('max_active_listings', $settings['max_active_listings']) }}" required @class(['inp', 'is-invalid' => $errors->has('max_active_listings')])>
        <x-error name="max_active_listings" />
      </div>
      <div class="field admin-settings-registration">
        <input type="hidden" name="allow_registration" value="0">
        <label class="check"><input type="checkbox" name="allow_registration" value="1" @checked(old('allow_registration', $settings['allow_registration']))> Allow new student registrations</label>
      </div>
      <div class="field full">
        <label for="announcement">Announcement banner</label>
        <input id="announcement" name="announcement" value="{{ old('announcement', $settings['announcement']) }}" maxlength="300" class="inp" placeholder="Shown at the top of every page. Leave empty to hide.">
        <x-error name="announcement" />
      </div>
    </div>
    <div class="form-actions"><button class="b by" type="submit" data-loading-text="Saving…"><i class="fa-solid fa-floppy-disk"></i>Save settings</button></div>
  </form>
  <aside class="panel stack settings-overview" aria-labelledby="settingsOverviewTitle">
    <div class="panel-head">
      <h3 id="settingsOverviewTitle"><i class="fa-solid fa-eye" aria-hidden="true"></i>Public site snapshot</h3>
    </div>
    <p class="mu">A quick look at the platform settings visitors will see.</p>

    <div class="settings-overview__identity">
      <span class="mu">Site identity</span>
      <strong id="settingsPreviewName">{{ $settingsSiteName }}</strong>
      <span id="settingsPreviewTagline">{{ $settingsTagline }}</span>
    </div>

    <div class="settings-overview__rows">
      <div class="settings-overview__row">
        <span>Student registrations</span>
        <span id="settingsPreviewRegistration" class="badge {{ $registrationEnabled ? 'badge-green' : 'badge-gray' }}">{{ $registrationEnabled ? 'Open' : 'Paused' }}</span>
      </div>
      <div class="settings-overview__row">
        <span>Active listings per student</span>
        <strong id="settingsPreviewListingLimit">{{ $settingsListingLimit }}</strong>
      </div>
      <div class="settings-overview__row">
        <span>Announcement banner</span>
        <span id="settingsPreviewAnnouncement" class="badge {{ $announcementEnabled ? 'badge-blue' : 'badge-gray' }}">{{ $announcementEnabled ? 'Visible' : 'Hidden' }}</span>
      </div>
    </div>

    <div class="settings-overview__note">
      <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
      <p>This snapshot reflects saved settings. Save your changes to update the public site.</p>
    </div>
  </aside>
  </div>
  </div>
  @push('scripts')
    <script src="{{ asset('js/admin/settings.js') }}"></script>
  @endpush
@endsection
