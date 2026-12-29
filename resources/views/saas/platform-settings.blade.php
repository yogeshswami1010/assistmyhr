@extends('saas.platform-layout')
@section('hide-ra-page-header', 'true')
@push('head-script')
@include('saas.platform-directory-styles')
@endpush
@section('platform-content')
<div class="directory-grid">
    <section class="card platform-directory" aria-labelledby="platform-signup-title">
        <div class="platform-directory-header">
            <div class="directory-title">
                <span class="directory-icon" aria-hidden="true"><x-ra-sidebar-icon name="company" /></span>
                <div><h2 id="platform-signup-title">Signup and trial settings</h2><p>Control who can create a workspace from the website.</p></div>
            </div>
            <span @class(['platform-directory-badge', 'is-positive' => ($settings['signup_enabled'] ?? '0') === '1'])>{{ ($settings['signup_enabled'] ?? '0') === '1' ? 'Signup open' : 'Signup closed' }}</span>
        </div>
        <form class="directory-form" method="post" action="{{ route('superadmin.settings.save') }}">
            @csrf
            <label for="signup-enabled">Public signup</label>
            <select id="signup-enabled" name="signup_enabled">
                <option value="1" @selected(($settings['signup_enabled'] ?? '0') === '1')>Open</option>
                <option value="0" @selected(($settings['signup_enabled'] ?? '0') !== '1')>Closed</option>
            </select>
            <p class="directory-help">New accounts receive a 30-day free trial with up to 3 users before a paid plan is assigned.</p>
            <button type="submit">Save signup settings</button>
        </form>
    </section>
    <section class="card platform-directory" aria-labelledby="platform-telephony-title">
        <div class="platform-directory-header">
            <div class="directory-title">
                <span class="directory-icon" aria-hidden="true"><x-ra-sidebar-icon name="job-alert" /></span>
                <div><h2 id="platform-telephony-title">Calling and SMS provider</h2><p>Manage Telnyx credentials for all clients.</p></div>
            </div>
            <span @class(['platform-directory-badge', 'is-positive' => !empty($settings['telnyx_api_key'])])>{{ !empty($settings['telnyx_api_key']) ? 'API key saved' : 'API key required' }}</span>
        </div>
        <form class="directory-form" method="post" action="{{ route('superadmin.telephony.save') }}">
            @csrf
            <label for="telnyx-api-key">Telnyx API key</label>
            <input id="telnyx-api-key" type="password" name="telnyx_api_key" autocomplete="new-password" aria-describedby="telnyx-api-help">
            <p id="telnyx-api-help" class="directory-help">{{ !empty($settings['telnyx_api_key']) ? 'Leave blank to keep the saved key.' : 'Add your key to enable calling and outgoing SMS.' }}</p>
            <label for="telnyx-public-key">Telnyx webhook public key</label>
            <input id="telnyx-public-key" name="telnyx_public_key" value="{{ $settings['telnyx_public_key'] ?? '' }}" aria-describedby="telnyx-public-help">
            <p id="telnyx-public-help" class="directory-help">Required to verify incoming SMS. Leave blank to keep an existing key.</p>
            <label for="telnyx-webhook-url">Incoming SMS webhook URL</label>
            <input id="telnyx-webhook-url" readonly value="{{ route('telnyx-webhook') }}" aria-describedby="telnyx-webhook-help">
            <p id="telnyx-webhook-help" class="directory-help">Paste this URL into the inbound webhook setting for the Telnyx Messaging Profile assigned to your SMS number. Assign numbers and enable features from each client’s details page.</p>
            <button type="submit">Save calling and SMS provider</button>
        </form>
    </section>
    <section id="trustii" class="card platform-directory" aria-labelledby="trustii-title">
        <div class="platform-directory-header">
            <div class="directory-title">
                <span class="directory-icon" aria-hidden="true"><x-ra-sidebar-icon name="job-applications" /></span>
                <div><h2 id="trustii-title">Trustii Background Checks</h2><p>One account and screening package for all clients with Trustii enabled.</p></div>
            </div>
            <span @class(['platform-directory-badge', 'is-positive' => $trustii !== null])>{{ $trustii ? 'Account saved' : 'Setup required' }}</span>
        </div>
        <form class="directory-form" method="post" action="{{ route('superadmin.trustii.save') }}">
            @csrf
            <label for="trustii-webhook">Webhook URL</label>
            <input id="trustii-webhook" readonly value="{{ route('trustii.webhook') }}" aria-describedby="trustii-webhook-help">
            <p class="directory-help" id="trustii-webhook-help">In Trustii, open Developers &rarr; Webhooks. Add this URL and select InquirySubjectStatusChanged for automatic status updates.</p>
            @if($pending = session('trustii_pending'))
                <label for="trustii-choice">Screening package</label>
                <select id="trustii-choice" name="trustii_choice" required>
                    <option value="">Choose a package</option>
                    @foreach($pending['packages'] as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
                <p class="directory-help">Choose the package for all enabled clients. The account has not been saved yet.</p>
                <button type="submit">Save selected package</button>
                <a href="{{ route('superadmin.settings') }}#trustii">Start over</a>
            @else
                <label for="trustii-token">API token</label>
                <input id="trustii-token" type="password" name="trustii_token" autocomplete="new-password" maxlength="8192" @required(!$trustii)>
                <p class="directory-help">{{ $trustii ? 'Leave blank to keep the saved token.' : 'Paste the full token without the Bearer prefix. It will be stored encrypted.' }}</p>
                @if(!empty($trustii['name']))
                    <p class="directory-help">Current package: {{ $trustii['name'] }}</p>
                @endif
                <p class="directory-help">{{ $trustii ? 'Keep the same account while checks are active.' : 'Demo tokens connect to the Trustii sandbox. If several packages are available, choose one by name.' }} Verification does not invite candidates.</p>
                <button type="submit">Verify and save Trustii</button>
            @endif
        </form>
    </section>
</div>
@endsection
