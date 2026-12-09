<div class="ats-attachment-picker">
    <label class="ats-attachments-heading" for="{{ $attachmentInputId }}"><i class="fa-solid fa-paperclip" aria-hidden="true"></i> Attachments</label>
    <input id="{{ $attachmentInputId }}" type="file" name="attachments[]" multiple aria-describedby="{{ $attachmentInputId }}-hint">
    <small id="{{ $attachmentInputId }}-hint">Up to 3 files, 2 MB each.</small>
</div>
