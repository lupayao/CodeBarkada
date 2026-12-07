{{--
    One round badge medal in its family's sail color, e.g. a yellow medal for speed.
    The badge comes from CodeBarkadaService::badgeInfo(); this only draws it.
    Use it like: <x-medal :badge="$badge" />  or, for a goal not reached yet: <x-medal :badge="$badge" locked />
--}}
@props(['badge', 'locked' => false, 'size' => 48])

@php
    // A small symbol for each family (the name is always written next to it too).
    $symbol = ['speed' => '»', 'level' => '▲', 'accuracy' => '◎', 'improvement' => '↑', 'practice' => '✦'][$badge['family']] ?? '★';
@endphp

<span @class(['medal', 'medal-'.$badge['tone'] => ! $locked, 'medal-locked' => $locked])
      style="--medal-size: {{ $size }}px" aria-hidden="true">{{ $symbol }}</span>
