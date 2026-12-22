{{-- One plant at four ages. The stem below or above it is drawn by the page. --}}
<svg viewBox="0 0 120 120" focusable="false">
    @switch($stage)
        @case('seed')
            <path d="M22 92C38 84 82 84 98 92L92 104H28Z" fill="#7a5238"/>
            <path d="M60 86C42 80 42 54 60 42C78 54 78 80 60 86Z" fill="#a9744c"/><path d="M60 82C56 70 56 58 60 48" fill="none" stroke="#5b3822" stroke-width="2.4" stroke-linecap="round"/>
            @break
        @case('sprout')
            <path d="M60 104V60" stroke="#5f7351" stroke-width="5" stroke-linecap="round"/>
            <path d="M60 62C58 42 42 30 20 30C22 50 38 62 60 62Z" fill="#7f9a6b"/><path d="M60 62C62 42 78 30 100 30C98 50 82 62 60 62Z" fill="#5f7351"/>
            @break
        @case('leaves')
            <path d="M60 106V22" stroke="#5f7351" stroke-width="5" stroke-linecap="round"/>
            <path d="M60 96C58 78 42 68 20 68C22 86 38 96 60 96Z" fill="#7f9a6b"/><path d="M60 84C62 66 78 56 100 56C98 74 82 84 60 84Z" fill="#5f7351"/>
            <path d="M60 64C58 48 44 38 26 38C28 54 42 64 60 64Z" fill="#5f7351"/><path d="M60 50C62 36 74 28 90 28C88 42 76 50 60 50Z" fill="#7f9a6b"/><path d="M60 32C50 24 50 12 60 4C70 12 70 24 60 32Z" fill="#7f9a6b"/>
            @break
        @case('flower')
            <path d="M60 110V60" stroke="#5f7351" stroke-width="5" stroke-linecap="round"/>
            <path d="M60 104C58 90 46 82 30 82C32 96 44 104 60 104Z" fill="#7f9a6b"/><path d="M60 98C62 84 74 76 90 76C88 90 76 98 60 98Z" fill="#5f7351"/>
            <g transform="translate(60 44)">@foreach (range(0, 315, 45) as $angle)<path d="M0 -8C-13 -18 -11 -36 0 -40C11 -36 13 -18 0 -8Z" fill="{{ $loop->even ? '#d98f62' : '#c26d40' }}" transform="rotate({{ $angle }})"/>@endforeach<circle r="11" fill="#f2c56b"/></g>
            @break
    @endswitch
</svg>
