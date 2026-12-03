<div class="scroll">
    <table class="platform-directory-table">
        <thead>
            <tr><th scope="col">When (UTC)</th><th scope="col">Action</th><th scope="col">Performed by</th><th scope="col">Affected account</th><th scope="col">Changes</th></tr>
        </thead>
        <tbody>
            @forelse($logs as $log)
                @php
                    $before = $log->before ?? [];
                    $after = $log->after ?? [];
                    $adminAction = str_starts_with($log->action, 'admin.');
                    $fields = array_unique(array_merge(array_keys($before), array_keys($after)));
                    $fields = array_filter($fields, fn ($field) => (!$adminAction || $field !== 'id')
                        && ($before[$field] ?? null) !== ($after[$field] ?? null));
                    if (in_array($log->action, ['admin.signed_in', 'admin.signed_out', 'admin.password_changed'], true)) {
                        $fields = [];
                    }
                @endphp
                <tr>
                    <td>
                        <time datetime="{{ $log->created_at?->toIso8601String() }}">{{ $log->created_at?->utc()->format('d M Y') }}</time><br>
                        <small>{{ $log->created_at?->utc()->format('H:i:s') }}</small>
                    </td>
                    <td><strong>{{ $log->action_label }}</strong><br><small>{{ $log->reason }}</small></td>
                    <td>
                        @if($log->admin_id)
                            {{ $log->admin?->name ?? 'Super admin' }} #{{ $log->admin_id }}
                            <br><small>{{ $log->admin?->email }}</small>
                        @else
                            Client / system
                        @endif
                    </td>
                    <td>
                        @if($adminAction)
                            {{ $after['name'] ?? $log->admin?->name ?? 'Super admin' }}
                            @if($after['id'] ?? $log->admin_id)
                                #{{ $after['id'] ?? $log->admin_id }}
                            @endif
                            <br><small>{{ $after['email'] ?? $log->admin?->email }}</small>
                        @elseif($log->tenant_id)
                            <a href="{{ route('superadmin.tenants.show', $log->tenant_id) }}">{{ $log->tenant?->name ?? 'Client' }} #{{ $log->tenant_id }}</a>
                        @elseif($log->action === 'tenant.deleted')
                            {{ $before['name'] ?? 'Client' }} #{{ $before['id'] ?? '' }}
                        @else
                            —
                        @endif
                    </td>
                    <td class="directory-changes">
                        @if(($collapseChanges ?? false) && $fields)
                            <details><summary>{{ count($fields) }} {{ count($fields) === 1 ? 'change' : 'changes' }}</summary>
                        @endif
                        @forelse($fields as $field)
                            <div><small>{{ ucfirst(str_replace('_', ' ', $field)) }}:
                                @if($before)
                                    {{ json_encode($before[$field] ?? null, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) }} →
                                @endif
                                {{ json_encode($after[$field] ?? null, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) }}
                            </small></div>
                        @empty
                            <small>—</small>
                        @endforelse
                        @if(($collapseChanges ?? false) && $fields)</details>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="platform-directory-empty">No activity found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
