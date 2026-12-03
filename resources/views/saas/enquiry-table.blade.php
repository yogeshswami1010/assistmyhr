<table class="enquiry-table" role="table">
    <thead role="rowgroup">
        <tr role="row">
            <th scope="col" role="columnheader">Enquiry</th>
            <th scope="col" role="columnheader">Contact</th>
            <th scope="col" role="columnheader">Received (UTC)</th>
            <th scope="col" role="columnheader"><span class="enquiry-sr-only">Action</span></th>
        </tr>
    </thead>
    <tbody role="rowgroup">
        @forelse($enquiries as $enquiry)
            <tr role="row" @class(['is-unread' => !$enquiry->read_at])>
                <td role="cell">
                    <div class="enquiry-subject">
                        <a href="{{ route('superadmin.enquiries.show', $enquiry) }}">{{ $enquiry->topic }}</a>
                        @unless($enquiry->read_at)<span class="enquiry-label new">Unread</span>@endunless
                    </div>
                    <div class="enquiry-row-meta">
                        <span class="enquiry-label">{{ $enquiry->kind_label }}</span>
                        <span>#{{ $enquiry->id }}</span>
                        @if($enquiry->notification_status === 'failed')<span class="enquiry-label failed">Email not sent</span>@endif
                    </div>
                </td>
                <td role="cell" class="enquiry-contact">
                    <strong>{{ $enquiry->name }}</strong>
                    <small>{{ $enquiry->email }}</small>
                    @if($enquiry->company)<small>{{ $enquiry->company }}</small>@endif
                </td>
                <td role="cell" class="enquiry-received">
                    <time datetime="{{ $enquiry->created_at->toIso8601String() }}">
                        {{ $enquiry->created_at->utc()->format('d M Y') }}
                        <small>{{ $enquiry->created_at->utc()->format('H:i') }} UTC</small>
                    </time>
                </td>
                <td role="cell" class="enquiry-row-action">
                    <a href="{{ route('superadmin.enquiries.show', $enquiry) }}" aria-label="View enquiry #{{ $enquiry->id }}">View <span aria-hidden="true">&rarr;</span></a>
                </td>
            </tr>
        @empty
            <tr role="row"><td role="cell" colspan="4" class="enquiry-empty">{{ $enquiryEmptyMessage }}</td></tr>
        @endforelse
    </tbody>
</table>
