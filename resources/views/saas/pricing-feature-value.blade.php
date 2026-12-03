<td>
    @if($value === 'Yes')
        <span class="preview-feature-icon preview-feature-included" aria-hidden="true">✓</span>
        <span class="preview-sr-only">Included</span>
    @elseif($value === 'No')
        <span class="preview-feature-icon preview-feature-excluded" aria-hidden="true">×</span>
        <span class="preview-sr-only">Not included</span>
    @else
        {{ is_int($value) ? number_format($value) : $value }}
    @endif
</td>
