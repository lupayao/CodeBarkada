{{--
    One island on the learning-path map: sand, a palm tree, and its number.
    Use it like: <x-island :number="3" state="current" />
    state: done (a red sail flag is planted), current (the shallows glow),
           locked (gray), soon (gray and faded: no lessons yet).
    Colors come from the isl-... classes in school.css (section 11).
--}}
@props(['number', 'state' => 'locked'])

<svg {{ $attributes->merge(['class' => 'island island-'.$state]) }} viewBox="0 0 120 90" width="120" height="90" aria-hidden="true" focusable="false">
    {{-- shallow water around the island --}}
    <ellipse class="isl-shallows" cx="60" cy="72" rx="56" ry="14"/>
    {{-- sand --}}
    <path class="isl-sand" d="M12 72 Q28 46 60 44 Q92 46 108 72 Z"/>
    {{-- palm tree: trunk, then leaves --}}
    <path class="isl-trunk" d="M66 52 Q69 36 60 22"/>
    <path class="isl-leaf" d="M60 22 Q46 12 34 20 Q46 18 60 24 Z"/>
    <path class="isl-leaf" d="M60 22 Q74 10 88 18 Q74 18 60 24 Z"/>
    <path class="isl-leaf" d="M60 22 Q50 26 44 40 Q54 30 61 25 Z"/>
    <path class="isl-leaf" d="M60 22 Q72 26 78 38 Q68 30 59 25 Z"/>
    {{-- a sail-red flag on a finished island --}}
    @if ($state === 'done')
        <line class="isl-pole" x1="88" y1="56" x2="88" y2="28"/>
        <polygon class="isl-flag" points="88,28 106,34 88,40"/>
    @endif
    {{-- the island's number --}}
    <circle class="isl-num" cx="22" cy="24" r="15"/>
    <text class="isl-num-text" x="22" y="29.5" text-anchor="middle">{{ $number }}</text>
</svg>
