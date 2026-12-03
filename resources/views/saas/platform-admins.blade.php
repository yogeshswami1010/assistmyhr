@extends('saas.platform-layout')
@section('page-subtitle', 'Review platform administrators and manage who has full platform access.')
@push('head-script')
@include('saas.platform-directory-styles')
@endpush
@section('platform-content')
<div class="directory-grid">
    <section class="card platform-directory" aria-labelledby="platform-admins-title">
        <div class="platform-directory-header">
            <div class="directory-title">
                <span class="directory-icon" aria-hidden="true"><x-ra-sidebar-icon name="team" /></span>
                <h2 id="platform-admins-title">Platform administrators</h2>
            </div>
            <span class="platform-directory-count">{{ number_format($admins->count()) }} {{ $admins->count() === 1 ? 'account' : 'accounts' }}</span>
        </div>
        <div class="scroll">
            <table class="platform-directory-table">
                <thead><tr><th scope="col">Account</th><th scope="col">Added (UTC)</th></tr></thead>
                <tbody>
                    @foreach($admins as $admin)
                        <tr>
                            <td>
                                <div class="platform-directory-client">
                                    <span class="platform-directory-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($admin->name, 0, 1)) }}</span>
                                    <div>
                                        <strong>{{ $admin->name }}</strong>
                                        @if($admin->id === $platformAdmin->id)<span class="platform-directory-badge">You</span>@endif
                                        <small>{{ $admin->email }}</small>
                                    </div>
                                </div>
                            </td>
                            <td><time>{{ $admin->created_at?->utc()->format('d M Y') ?? '—' }}</time></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
    <section class="card platform-directory" aria-labelledby="new-admin-title">
        <div class="platform-directory-header">
            <div class="directory-title">
                <span class="directory-icon" aria-hidden="true"><x-ra-sidebar-icon name="job-onboard" /></span>
                <div><h2 id="new-admin-title">Add super admin</h2><p>This account will have full super admin access.</p></div>
            </div>
        </div>
        <form class="directory-form" method="post" action="{{ route('superadmin.admins.store') }}">
            @csrf
            <label for="admin-name">Full name</label>
            <input id="admin-name" name="name" value="{{ old('name') }}" required maxlength="150" autocomplete="off">
            <label for="admin-email">Email address</label>
            <input id="admin-email" name="email" type="email" value="{{ old('email') }}" required maxlength="254" autocomplete="off">
            <div class="fields">
                <div><label for="admin-password">New admin password</label><input id="admin-password" name="password" type="password" required minlength="12" maxlength="200" autocomplete="new-password" aria-describedby="admin-password-help"></div>
                <div><label for="admin-password-confirmation">Confirm password</label><input id="admin-password-confirmation" name="password_confirmation" type="password" required minlength="12" maxlength="200" autocomplete="new-password"></div>
            </div>
            <p id="admin-password-help" class="directory-help">Use at least 12 characters.</p>
            <label for="admin-current-password">Your current password</label>
            <input id="admin-current-password" name="current_password" type="password" autocomplete="current-password" required>
            <button type="submit">Create super admin</button>
        </form>
    </section>
</div>
@endsection
