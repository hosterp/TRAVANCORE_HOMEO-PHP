@php
    $infoId = $infoId ?? 'product-search-expiry-info';
    $legendId = $legendId ?? 'product-search-expiry-legend';
@endphp

<span
    class="ps-expiry-info"
    id="{{ $infoId }}"
    tabindex="0"
    role="button"
    aria-label="Expiry row colours"
    aria-describedby="{{ $legendId }}"
>
    <span class="ps-expiry-info-icon" aria-hidden="true">i</span>
    <span class="ps-expiry-legend" id="{{ $legendId }}" role="tooltip" hidden>
        <span class="ps-expiry-legend-title">Expiry row colours</span>
        <span class="ps-expiry-legend-row"><span class="ps-expiry-swatch ps-expiry-expired"></span>Expired</span>
        <span class="ps-expiry-legend-row"><span class="ps-expiry-swatch ps-expiry-expiring_30"></span>Expiring in 30 / 60 days</span>
        <span class="ps-expiry-legend-row"><span class="ps-expiry-swatch ps-expiry-expiring_90"></span>Expiring in 90 days</span>
        <span class="ps-expiry-legend-row"><span class="ps-expiry-swatch ps-expiry-expiring_120"></span>Expiring in 120 days or more</span>
        <span class="ps-expiry-legend-row"><span class="ps-expiry-swatch ps-expiry-safe"></span>Safe</span>
        <span class="ps-expiry-legend-row"><span class="ps-expiry-swatch ps-expiry-no_expiry"></span>No expiry</span>
        <span class="ps-expiry-legend-note">Hover the icon or click it to keep this list open.</span>
    </span>
</span>
