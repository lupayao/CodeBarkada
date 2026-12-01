@extends('layouts.app')

@section('title', 'Leaderboard')

@section('content')
    <div class="mb-4">
        <span class="kicker">Typing</span>
        <h1 class="mt-2">Leaderboard</h1>
        <p class="text-body-secondary mb-0">
            Ranked by the highest level passed, then by best speed. Only tests with at least {{ $minAccuracy }}% accuracy count.
        </p>
    </div>

    {{-- Grade filter: plain links, so it works without JavaScript --}}
    <nav class="d-flex flex-wrap gap-2 mb-4" aria-label="Filter by grade">
        <a href="{{ route('leaderboard') }}" @class(['btn btn-sm', 'btn-primary' => ! $grade, 'btn-outline-light' => $grade])
           @if (! $grade) aria-current="page" @endif>All grades</a>
        @foreach ($grades as $g)
            <a href="{{ route('leaderboard', ['grade' => $g]) }}" @class(['btn btn-sm', 'btn-primary' => $grade === $g, 'btn-outline-light' => $grade !== $g])
               @if ($grade === $g) aria-current="page" @endif>Grade {{ $g }}</a>
        @endforeach
    </nav>

    {{-- Your own rank, even when you're not in the top rows --}}
    @if (auth()->user()->isMember())
        <div class="card p-3 mb-4 d-flex flex-row align-items-center gap-3">
            <x-avatar :user="auth()->user()" size="40" />
            @if ($board['mine'])
                <div>
                    <div class="fw-bold">Your rank: #{{ $board['mine']['rank'] }} of {{ $board['total'] }}</div>
                    <div class="small text-body-secondary">
                        Level {{ $board['mine']['level'] }} passed · Best: {{ $board['mine']['best']->wpm }} WPM at {{ $board['mine']['best']->accuracy }}% accuracy
                    </div>
                </div>
            @else
                <div>
                    <div class="fw-bold">You're not ranked yet{{ $grade ? ' in Grade '.$grade : '' }}</div>
                    <div class="small text-body-secondary">Finish a typing test with at least {{ $minAccuracy }}% accuracy to join the board.</div>
                </div>
                <a class="btn btn-primary btn-sm ms-auto" href="{{ route('typing.show') }}">Take a test</a>
            @endif
        </div>
    @endif

    <div class="card p-4">
        @if ($board['rows']->isEmpty())
            <p class="text-body-secondary mb-0">No one is ranked yet{{ $grade ? ' in Grade '.$grade : '' }}. Be the first!</p>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Rank</th>
                            <th scope="col">Member</th>
                            <th scope="col">Grade</th>
                            <th scope="col" class="text-end">Highest level</th>
                            <th scope="col" class="text-end">Best WPM</th>
                            <th scope="col" class="text-end">Accuracy</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($board['rows'] as $row)
                            {{-- Codenames only: other members can see this page --}}
                            <tr @class(['lb-me' => $row['member']->is(auth()->user())])>
                                <td>
                                    <span @class(['lb-rank', 'lb-medal-'.$row['rank'] => $row['rank'] <= 3])>{{ $row['rank'] }}</span>
                                </td>
                                <td>
                                    <span class="d-flex align-items-center gap-2">
                                        <x-avatar :user="$row['member']" size="28" />
                                        <span>
                                            {{ $row['member']->codename }}
                                            @if ($row['member']->is(auth()->user()))
                                                <span class="badge rounded-pill tone-sun">You</span>
                                            @endif
                                            @if ($row['title'])
                                                <span class="d-block small text-body-secondary">{{ $row['title'] }}</span>
                                            @endif
                                        </span>
                                    </span>
                                </td>
                                <td>{{ $row['member']->grade ?? '–' }}</td>
                                <td class="text-end fw-bold">{{ $row['level'] }}</td>
                                <td class="text-end">{{ $row['best']->wpm }}</td>
                                <td class="text-end">{{ $row['best']->accuracy }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($board['total'] > $board['rows']->count())
                <p class="small text-body-secondary mt-3 mb-0">Showing the top {{ $board['rows']->count() }} of {{ $board['total'] }} ranked members.</p>
            @endif
        @endif
    </div>
@endsection
