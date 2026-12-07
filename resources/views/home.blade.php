@extends('layouts.app')

@section('title', 'Home')

{{--
    The member dashboard. Every number comes from CodeBarkadaService::memberDashboard()
    ($dash) and ::crewCard() ($card); this page only lays them out.
--}}
@section('content')
    <div class="mb-4">
        <span class="kicker">Member dashboard</span>
        <h1 class="h2 mt-2 mb-1">Welcome back, {{ $member->displayName() }}</h1>
        <p class="text-body-secondary mb-0">{{ $tagline }}</p>
    </div>

    {{-- 1. Crew card, and what to do next --}}
    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <x-crew-card :member="$member" :card="$card" :download="route('card.download')" class="h-100" />
        </div>
        <div class="col-lg-5 d-flex flex-column gap-4">
            <section class="card p-4 flex-fill next-up" aria-labelledby="next-lesson">
                <span class="stat-label">📘 Next lesson</span>
                @if ($dash['next']['lesson'])
                    <h2 class="h5 my-2" id="next-lesson">{{ $dash['next']['lesson']['label'] }}</h2>
                    <a class="btn btn-primary align-self-start mt-auto" href="{{ route('learn.show', $dash['next']['lesson']['slug']) }}">Continue learning →</a>
                @else
                    <h2 class="h5 my-2" id="next-lesson">All lessons so far are done!</h2>
                    <p class="small text-body-secondary">New islands are on the way.</p>
                    <a class="btn btn-outline-light align-self-start mt-auto" href="{{ route('learn.index') }}">See the map</a>
                @endif
            </section>
            <section class="card p-4 flex-fill next-up" aria-labelledby="next-typing">
                <span class="stat-label">⌨ Next typing goal</span>
                <h2 class="h5 my-2" id="next-typing">Level {{ $dash['next']['typing']['level'] }} · {{ $dash['next']['typing']['stage'] }}</h2>
                <p class="small text-body-secondary">
                    Reach <b class="text-body">{{ $dash['next']['typing']['wpm'] }} WPM</b>
                    at <b class="text-body">{{ $dash['next']['typing']['accuracy'] }}%</b> accuracy to pass.
                </p>
                <a class="btn btn-primary align-self-start mt-auto" href="{{ route('typing.show') }}">Take a typing test →</a>
            </section>
        </div>
    </div>

    {{-- 2. Stat tiles --}}
    <h2 class="visually-hidden">Your numbers</h2>
    <div class="row g-3 mb-4">
        @foreach ($dash['tiles'] as $tile)
            <div class="col-6 col-md-4 col-xl">
                <div class="card stat-tile tone-{{ $tile['tone'] }} p-3 h-100">
                    <span class="stat-label">{{ $tile['label'] }}</span>
                    <span class="stat-value">{{ $tile['value'] }}</span>
                    <span class="small text-body-secondary">{{ $tile['note'] }}</span>
                </div>
            </div>
        @endforeach
    </div>

    {{-- 3. The voyage at a glance: every island in one row (scrolls sideways on phones) --}}
    <section class="card p-4 mb-4" aria-labelledby="voyage-strip">
        <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-2">
            <h2 class="h5 mb-0" id="voyage-strip">Your voyage</h2>
            <a class="small" href="{{ route('learn.index') }}">Open the map →</a>
        </div>
        <ol class="voyage-strip list-unstyled mb-0">
            @foreach ($dash['islands'] as $island)
                <li class="voyage-strip-stop voyage-{{ $island['state'] }}">
                    <div class="position-relative">
                        <x-island :number="$island['number']" :state="$island['state']" />
                        @if ($island['state'] === 'current')
                            <x-boat-bot size="34" class="voyage-strip-boat" label="You are here" />
                        @endif
                    </div>
                    <span class="small">{{ $island['name'] }}</span>
                </li>
            @endforeach
        </ol>
    </section>

    <div class="row g-4 mb-4">
        {{-- 4. WPM trend: one line, so the title names it (no legend). Hover a dot for its numbers. --}}
        <div class="col-lg-7">
            <section class="card p-4 h-100" aria-labelledby="trend-title">
                <h2 class="h5 mb-1" id="trend-title">Typing speed (WPM), last 10 tests</h2>
                @if ($dash['trend'])
                    @php($t = $dash['trend'])
                    <p class="small text-body-secondary mb-2">Dashed line: the {{ $t['target']['wpm'] }} WPM you need for your next level.</p>
                    <svg class="wpm-chart" viewBox="0 0 600 220" role="img"
                         aria-label="Line chart of WPM for your last {{ count($t['points']) }} typing tests. The table below has the same numbers.">
                        @foreach ($t['grid'] as $line)
                            <line class="wpm-grid" x1="{{ $t['left'] }}" x2="{{ $t['right'] }}" y1="{{ $line['y'] }}" y2="{{ $line['y'] }}" />
                            <text class="wpm-axis" x="{{ $t['left'] - 8 }}" y="{{ $line['y'] + 4 }}" text-anchor="end">{{ $line['label'] }}</text>
                        @endforeach
                        <line class="wpm-target" x1="{{ $t['left'] }}" x2="{{ $t['right'] }}" y1="{{ $t['target']['y'] }}" y2="{{ $t['target']['y'] }}" />
                        <polyline class="wpm-line" points="{{ $t['line'] }}" />
                        @foreach ($t['points'] as $p)
                            <g class="wpm-point">
                                <title>{{ $p['date'] }} · level {{ $p['level'] }}: {{ $p['wpm'] }} WPM, {{ $p['accuracy'] }}%{{ $p['passed'] ? ' (passed)' : '' }}</title>
                                {{-- a big invisible circle so the dot is easy to hover or tap --}}
                                <circle class="wpm-hit" cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="14" />
                                <circle class="wpm-dot" cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="5" />
                            </g>
                        @endforeach
                        {{-- direct label on the newest test only --}}
                        @php($last = end($t['points']))
                        <text class="wpm-label" x="{{ $last['x'] }}" y="{{ $last['y'] - 12 }}" text-anchor="end">{{ $last['wpm'] }} WPM</text>
                        <text class="wpm-axis" x="{{ $t['left'] }}" y="{{ $t['bottom'] + 22 }}">{{ $t['points'][0]['date'] }}</text>
                        <text class="wpm-axis" x="{{ $t['right'] }}" y="{{ $t['bottom'] + 22 }}" text-anchor="end">{{ $last['date'] }}</text>
                    </svg>
                    <details class="small mt-2">
                        <summary>Show as a table</summary>
                        <div class="table-responsive mt-2">
                            <table class="table table-sm mb-0">
                                <thead><tr><th>Date</th><th>Level</th><th>WPM</th><th>Accuracy</th><th>Passed</th></tr></thead>
                                <tbody>
                                    @foreach ($t['points'] as $p)
                                        <tr><td>{{ $p['date'] }}</td><td>{{ $p['level'] }}</td><td>{{ $p['wpm'] }}</td><td>{{ $p['accuracy'] }}%</td><td>{{ $p['passed'] ? 'Yes' : 'No' }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </details>
                @else
                    <p class="text-body-secondary mb-0 mt-2">Take at least 2 typing tests to see your speed line here.</p>
                @endif
            </section>
        </div>

        {{-- 5. The badges you're closest to --}}
        <div class="col-lg-5">
            <section class="card p-4 h-100" aria-labelledby="goals-title">
                <h2 class="h5 mb-3" id="goals-title">Closest badges</h2>
                <ul class="list-unstyled d-grid gap-3 mb-0">
                    @foreach ($dash['goals'] as $goal)
                        <li class="d-flex align-items-center gap-3">
                            <x-medal :badge="$goal" locked />
                            <span class="flex-grow-1 min-w-0">
                                <b class="d-block">{{ $goal['fullName'] }}</b>
                                <span class="small text-body-secondary d-block">{{ $goal['detail'] }}</span>
                                <x-stat-bar :label="$goal['unit']" :count="$goal['current'].' / '.$goal['goal']" :percent="$goal['percent']" />
                            </span>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>
    </div>

    {{-- 6. Recent activity --}}
    <section class="card p-4" aria-labelledby="activity-title">
        <h2 class="h5 mb-3" id="activity-title">Recent activity</h2>
        @if ($dash['activity'])
            <ul class="list-unstyled mb-0">
                @foreach ($dash['activity'] as $item)
                    <li class="d-flex gap-3 py-2 border-bottom">
                        <span aria-hidden="true">{{ $item['icon'] }}</span>
                        <span class="flex-grow-1 min-w-0">{{ $item['text'] }}</span>
                        <time class="small text-body-secondary text-nowrap" datetime="{{ $item['when']->toIso8601String() }}">{{ $item['when']->diffForHumans() }}</time>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="text-body-secondary mb-0">Nothing yet. Start a lesson or take a typing test!</p>
        @endif
    </section>
@endsection
