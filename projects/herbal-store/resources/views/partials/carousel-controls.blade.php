{{-- $what: plural noun used in the button names --}}
<div class="carousel-controls">
    <div class="carousel-progress" aria-hidden="true"><span data-carousel-progress></span></div>
    <div class="carousel-arrows">
        <button type="button" class="carousel-arrow" data-carousel-prev aria-label="Previous {{ $what }}"><svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M19 12H5m6-6-6 6 6 6"/></svg></button>
        <button type="button" class="carousel-arrow" data-carousel-next aria-label="Next {{ $what }}"><svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></button>
    </div>
</div>
