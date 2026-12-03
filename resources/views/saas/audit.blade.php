<div class="scroll">
    <table>
        <thead>
            <tr><th>When (UTC)</th><th>Action</th><th>Performed by</th><th>Affected account</th><th>Changes</th></tr>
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
                    <td>{{ $log->created_at }}</td>
                    <td>{{ $log->action_label }}<br><small>{{ $log->reason }}</small></td>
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
                    <td>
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
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">No activity found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
