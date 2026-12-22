{{-- Progress drawn as a plant: --growth (0 to 1) draws the stem and opens each leaf and flower it reaches.
     $steps = flowers, $leaves = leaves along the stem, $growth = starting point. --}}
@php
    $leaves ??= 15;
    $wave = fn (float $at): float => 30 + 10 * sin($at * M_PI * $leaves / 3);
    $stem = collect(range(0, 60))->map(fn (int $i): string => ($i ? 'L' : 'M').round($i / 60 * 1000, 1).' '.round($wave($i / 60), 2))->implode(' ');
@endphp
<div class="vine" data-vine aria-hidden="true" style="--growth: {{ $growth ?? 1 }}">
    <svg class="vine-stem" viewBox="0 0 1000 60" preserveAspectRatio="none">
        <path class="vine-guide" d="{{ $stem }}"/>
        <path class="vine-grown" pathLength="1" d="{{ $stem }}"/>
    </svg>
    @for ($i = 0; $i < $leaves; $i++)
        @php $at = ($i + .5) / $leaves; @endphp
        <span class="vine-leaf" style="--at: {{ round($at, 3) }}; --y: {{ round($wave($at), 1) }}px; --turn: {{ $i % 2 ? 38 : -38 }}deg"><svg viewBox="0 0 30 16"><path d="M0 8C7-1 20-1 30 8 20 17 7 17 0 8Z"/></svg></span>
    @endfor
    @for ($step = 1; $step <= $steps; $step++)
        <span class="vine-flower" style="--at: {{ round($step / $steps - .075, 3) }}; --y: {{ round($wave($step / $steps), 1) }}px; left: {{ round($step / $steps * 100, 2) }}%">
            <svg viewBox="-20 -20 40 40">@for ($petal = 0; $petal < 8; $petal++)<ellipse cy="-11" rx="4.6" ry="8" transform="rotate({{ $petal * 45 }})"/>@endfor<circle r="5.6"/></svg>
        </span>
    @endfor
</div>
