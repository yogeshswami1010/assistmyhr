<fieldset data-signing-recipients data-primary-email="{{ $primaryEmail ?? '' }}" class="my-4 space-y-3 rounded-xl border border-slate-200 p-3">
    <legend class="px-1 text-sm font-semibold">Recipients</legend>
    <div class="flex flex-wrap items-center gap-3">
        <input type="hidden" name="send_in_order" value="0">
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="send_in_order" value="1" @checked(old('send_in_order', true))>
            Send in order
        </label>
        <button type="button" data-add-me data-email="{{ $user->email }}" data-name="{{ $user->name }}" class="btn btn-outline-secondary btn-sm">Add me</button>
    </div>
    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-slate-50 p-3 text-sm">
        <span><strong data-primary-label>1.</strong> {{ $firstSigner }}</span>
        <span class="text-slate-600">Needs to sign</span>
    </div>
    <div data-extra-signers class="space-y-2"></div>
    <button type="button" data-add-signer class="btn btn-outline-primary text-sm">Add recipient</button>
    <p data-order-help class="text-xs text-slate-600">Each recipient gets the document after the previous recipient finishes.</p>
    <p data-recipient-feedback class="text-sm text-slate-600" role="status" hidden></p>
    <template>
        <div class="rounded-lg border border-slate-200 p-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p data-signer-number class="text-sm font-semibold"></p>
                <div class="flex flex-wrap gap-1" data-order-controls>
                    <button type="button" data-move-up class="btn btn-outline-secondary btn-sm">Move up</button>
                    <button type="button" data-move-down class="btn btn-outline-secondary btn-sm">Move down</button>
                </div>
            </div>
            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                <label class="block text-sm">Email <input type="email" data-signer-field="email" maxlength="254" required class="form-control w-full"></label>
                <label class="block text-sm">Name (optional) <input type="text" data-signer-field="name" maxlength="150" class="form-control w-full"></label>
                <label class="block text-sm">Role
                    <select data-signer-field="role" class="form-control w-full">
                        <option value="SIGN">Needs to sign</option>
                        <option value="VIEW">Receives a copy</option>
                    </select>
                </label>
            </div>
            <details class="my-2 text-sm">
                <summary class="cursor-pointer font-medium">Customize recipient</summary>
                <label class="mt-2 block">Private note <textarea data-signer-field="note" maxlength="500" rows="2" class="form-control w-full"></textarea></label>
            </details>
            <button type="button" data-remove-signer class="btn btn-outline-secondary btn-sm">Remove recipient</button>
        </div>
    </template>
</fieldset>

@once
    @push('footer-script')
        <script defer src="{{ asset('js/document-sign-recipients.js') }}?v={{ filemtime(public_path('js/document-sign-recipients.js')) }}"></script>
    @endpush
@endonce
