<fieldset data-signing-recipients data-primary-email="{{ $primaryEmail ?? '' }}" class="sign-recipient-panel">
    <legend class="px-1 text-sm font-semibold">Recipients</legend>
    <div class="sign-recipient-toolbar">
        <button type="button" data-add-signer class="sign-recipient-button sign-recipient-primary">+ Add recipient</button>
        <button type="button" data-add-me data-email="{{ $user->email }}" data-name="{{ $user->name }}" class="sign-recipient-button">Add me</button>
        <input type="hidden" name="send_in_order" value="0">
        <label class="sign-recipient-order">
            <input type="checkbox" name="send_in_order" value="1" @checked(old('send_in_order', true))>
            Send in order
        </label>
    </div>
    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-slate-50 p-3 text-sm">
        <span><strong data-primary-label>1.</strong> {{ $firstSigner }}</span>
        <span class="text-slate-600">Needs to sign</span>
    </div>
    <div data-extra-signers class="space-y-2"></div>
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
    <style>
        .sign-recipient-panel { min-width: 0; margin: 0 0 18px; padding: 14px; border: 1px solid #dbe4f0; border-radius: 12px; }
        .sign-recipient-panel legend { padding: 0 5px; font-weight: 700; font-size: 1rem; }
        .sign-recipient-toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-bottom: 12px; }
        .sign-recipient-panel > div + div { margin-top: 8px; }
        .sign-recipient-panel > p { margin-top: 8px; }
        .sign-recipient-button { padding: 7px 11px; border: 1px solid #bacbe4; border-radius: 7px; background: #fff; color: #25456f; font-size: .875rem; font-weight: 650; cursor: pointer; }
        .sign-recipient-primary { background: #245bd6; border-color: #245bd6; color: #fff; }
        .sign-recipient-button:disabled { opacity: .5; cursor: default; }
        .sign-recipient-button:focus-visible { outline: 2px solid #245bd6; outline-offset: 2px; }
        .sign-recipient-order { display: inline-flex; align-items: center; gap: 6px; font-size: .875rem; }
        .sign-recipient-panel .sign-recipient-order input[type="checkbox"] {
            appearance: auto; position: static; opacity: 1; width: 16px; height: 16px; margin: 0; clip: auto; clip-path: none; accent-color: #245bd6;
        }
    </style>
    @include('admin.document-sign.recipient-controls-script')
@endonce
