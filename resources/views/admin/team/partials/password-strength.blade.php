<div id="{{ $passwordHintId }}" class="mt-1 text-[12px] text-[#64748B]" data-password-strength-for="{{ $passwordInputId }}">
    <p>@lang('messages.teamPasswordRequirements')</p>
    <div class="mt-1 flex items-center gap-2">
        <div class="h-1 flex-1 overflow-hidden rounded-full bg-slate-200" aria-hidden="true">
            <div class="h-full rounded-full" data-password-strength-bar style="width: 0"></div>
        </div>
        <span role="status" data-password-strength-label></span>
    </div>
</div>

@once
    @push('footer-script')
        <script>
            (() => {
                const levels = [
                    { label: '', width: '0%', color: '' },
                    { label: @json(__('Weak')), width: '33%', color: '#15803d' },
                    { label: @json(__('Normal')), width: '66%', color: '#ca8a04' },
                    { label: @json(__('Hard')), width: '100%', color: '#b91c1c' },
                ];

                for (const meter of document.querySelectorAll('[data-password-strength-for]')) {
                    const input = document.getElementById(meter.dataset.passwordStrengthFor);
                    const bar = meter.querySelector('[data-password-strength-bar]');
                    const label = meter.querySelector('[data-password-strength-label]');

                    function updateStrength() {
                        const password = input.value;
                        const requirements = [
                            [...password].length >= 8,
                            /\p{Lu}/u.test(password),
                            /\p{Nd}/u.test(password),
                            /[\p{P}\p{S}]/u.test(password),
                        ];
                        const met = requirements.filter(Boolean).length;
                        const level = levels[password ? Math.max(1, met - 1) : 0];
                        bar.style.width = level.width;
                        bar.style.backgroundColor = level.color;
                        if (label.textContent !== level.label) label.textContent = level.label;
                    }

                    input.addEventListener('input', updateStrength);
                    updateStrength();
                }
            })();
        </script>
    @endpush
@endonce
