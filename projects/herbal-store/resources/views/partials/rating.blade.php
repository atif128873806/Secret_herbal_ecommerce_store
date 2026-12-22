{{-- $value: 0-5, $count: number shown in brackets, $label: optional word after the count --}}
<div class="rating" role="img" aria-label="Demo rating {{ number_format((float) $value, 1) }} out of 5 from {{ number_format($count) }} sample reviews">
    <span class="rating-stars" style="--rating: {{ round((float) $value / 5 * 100, 1) }}%" aria-hidden="true">★★★★★</span>
    <span class="review-count" aria-hidden="true">{{ number_format((float) $value, 1) }} ({{ number_format($count) }}{{ isset($label) ? ' '.$label : '' }})</span>
</div>
