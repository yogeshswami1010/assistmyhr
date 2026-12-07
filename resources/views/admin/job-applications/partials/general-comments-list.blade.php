@forelse($comments as $comment)
    <article class="ja-note">
        <div class="ja-note-meta">
            <span class="ja-note-author">{{ $comment->user?->name ?? __('Former team member') }}</span>
            <span class="ja-note-time">{{ $comment->created_at->setTimezone('America/Toronto')->format('d M Y, h:i A') }}</span>
        </div>
        <p class="ja-note-body" style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $comment->comment }}</p>
        <div class="ja-note-actions">
            @if($user->cans('edit_job_applications') && $comment->canEdit($user))
                <details style="flex:1">
                    <summary class="ja-note-btn">Edit</summary>
                    <form class="ja-general-comment-form" method="POST" action="{{ route('admin.job-applications.general-comments.update', [$application->id, $comment->id]) }}">
                        @csrf
                        @method('PUT')
                        <textarea name="comment" aria-label="Edit general comment" rows="3" class="ja-note-textarea" maxlength="5000" required>{{ $comment->comment }}</textarea>
                        <button class="ja-save-note-btn" type="submit">Save</button>
                    </form>
                </details>
            @endif
            @if($user->hasRole('admin') || ($user->cans('edit_job_applications') && $comment->canDelete($user)))
                <form class="ja-general-comment-form" data-delete-comment method="POST" action="{{ route('admin.job-applications.general-comments.destroy', [$application->id, $comment->id]) }}">
                    @csrf
                    @method('DELETE')
                    <button class="ja-note-btn" type="submit" style="color:#b91c1c">Delete</button>
                </form>
            @endif
        </div>
    </article>
@empty
    <div class="ja-tab-loading">No general comments for this company yet.</div>
@endforelse
