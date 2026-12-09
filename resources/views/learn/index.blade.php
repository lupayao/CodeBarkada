@extends('layouts.app')

@section('title', 'Learning path')

@section('content')
    {{-- Header: where you are on the voyage --}}
    <div class="card p-4 mb-4">
        <div class="row g-3 align-items-center">
            <div class="col-md-7">
                <div class="kicker">Learning path · {{ $path['track'] }}</div>
                <h1 class="h2 mb-1">Your voyage</h1>
                <p class="text-body-secondary mb-0">Sail from island to island. Each lesson you finish opens the next one.</p>
            </div>
            <div class="col-md-5">
                <div class="d-flex justify-content-between small mb-1">
                    <span class="fw-bold">Lessons finished</span>
                    <span>{{ $path['done'] }} of {{ $path['total'] }}</span>
                </div>
                <div class="stat-bar-track mb-3" role="progressbar" aria-label="Lessons finished"
                     aria-valuenow="{{ $path['percent'] }}" aria-valuemin="0" aria-valuemax="100">
                    <div class="stat-bar-fill" style="width: {{ $path['percent'] }}%"></div>
                </div>
                @if ($path['next'])
                    <a class="btn btn-primary" href="{{ route('learn.show', $path['next']) }}">Continue the voyage →</a>
                @endif
            </div>
        </div>
    </div>

    {{-- One sea per leg, with its islands zig-zagging down like a route --}}
    @foreach ($path['legs'] as $leg)
        <section class="mb-4" aria-labelledby="leg-{{ $leg['number'] }}">
            <div class="kicker">Leg {{ $leg['number'] }}</div>
            <h2 class="h3 mb-1" id="leg-{{ $leg['number'] }}">{{ $leg['name'] }}</h2>
            <p class="text-body-secondary">{{ $leg['about'] }}</p>

            <ol class="voyage list-unstyled mb-0">
                @foreach ($leg['islands'] as $island)
                    <li class="voyage-stop voyage-{{ $island['state'] }}">
                        <div class="voyage-island">
                            <x-island :number="$island['number']" :state="$island['state']" />
                            @if ($island['state'] === 'current')
                                <x-boat-bot size="52" class="voyage-boat" label="You are here" />
                            @endif
                        </div>

                        <div class="min-w-0">
                            <h3 class="h5 mb-1">{{ $island['name'] }}</h3>
                            <p class="small text-body-secondary mb-2">
                                @switch($island['state'])
                                    @case('done') ✓ Island cleared @break
                                    @case('current') ⛵ You are here @break
                                    @case('locked') 🔒 Finish the islands before it to open @break
                                    @default Coming soon
                                @endswitch
                            </p>

                            @if ($island['lessons'])
                                <ul class="list-unstyled d-flex flex-wrap gap-2 mb-0">
                                    @foreach ($island['lessons'] as $item)
                                        <li>
                                            @if ($item['state'] === 'done')
                                                <a class="btn btn-sm btn-outline-light" href="{{ route('learn.show', $item['slug']) }}">
                                                    ✓ {{ $island['number'] }}.{{ $item['number'] }} {{ $item['title'] }}
                                                </a>
                                            @elseif ($item['state'] === 'next')
                                                <a class="btn btn-sm btn-primary" href="{{ route('learn.show', $item['slug']) }}">
                                                    ▶ {{ $island['number'] }}.{{ $item['number'] }} {{ $item['title'] }}
                                                </a>
                                            @else
                                                <span class="lesson-locked">🔒 {{ $island['number'] }}.{{ $item['number'] }} {{ $item['title'] }}</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @endif

                            {{-- 📖 the Handbook chapter and 🧭 CSES problems for this island (any island: read ahead if you like) --}}
                            @if ($island['read'] || $island['practice'])
                                <ul class="island-extras list-unstyled small mt-2 mb-0">
                                    @if ($island['read'])
                                        <li>
                                            📖 <a href="{{ $handbookUrl }}" target="_blank" rel="noopener noreferrer">Handbook<span class="visually-hidden"> (opens in a new tab)</span></a>:
                                            {{ $island['read'] }}
                                        </li>
                                    @endif
                                    @if ($island['practice'])
                                        <li>
                                            🧭 Keep sailing:
                                            @foreach ($island['practice'] as $problem)
                                                <a href="{{ $problem['url'] }}" target="_blank" rel="noopener noreferrer">{{ $problem['name'] }}<span class="visually-hidden"> (CSES, opens in a new tab)</span></a>@if (! $loop->last) · @endif
                                            @endforeach
                                        </li>
                                    @endif
                                </ul>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>
    @endforeach
@endsection
