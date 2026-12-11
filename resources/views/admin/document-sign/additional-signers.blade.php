<fieldset data-signing-recipients class="my-4 space-y-2 rounded-xl border border-slate-200 p-3">
    <legend class="px-1 text-sm font-semibold">Signing order</legend>
    <p class="text-sm"><strong>1.</strong> {{ $firstSigner }}</p>
    <div data-extra-signers class="space-y-2"></div>
    <button type="button" data-add-signer class="btn btn-outline-primary text-sm">Add signer</button>
    <p class="text-xs text-slate-600">Zoho invites each signer after the previous signer finishes.</p>
    <template>
        <div class="rounded-lg border border-slate-200 p-2">
            <p data-signer-number class="mb-1 text-sm font-semibold"></p>
            <label class="mb-2 block text-sm">Email <input type="email" data-signer-field="email" maxlength="254" required class="form-control w-full"></label>
            <label class="mb-2 block text-sm">Name (optional) <input type="text" data-signer-field="name" maxlength="150" class="form-control w-full"></label>
            <button type="button" data-remove-signer class="btn btn-outline-secondary btn-sm">Remove signer</button>
        </div>
    </template>
</fieldset>

@once
    @push('footer-script')
        <script defer src="{{ asset('js/document-sign-recipients.js') }}?v={{ filemtime(public_path('js/document-sign-recipients.js')) }}"></script>
    @endpush
@endonce
