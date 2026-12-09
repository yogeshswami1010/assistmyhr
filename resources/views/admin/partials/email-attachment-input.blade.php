<label for="{{ $attachmentInputId }}">Attachments</label>
<input id="{{ $attachmentInputId }}" type="file" name="attachments[]" multiple aria-describedby="{{ $attachmentInputId }}-hint">
<small id="{{ $attachmentInputId }}-hint">Up to 3 files, 2 MB each.</small>
