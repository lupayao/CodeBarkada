@extends('layouts.app')

@section('title', 'Resources')

{{--
    The Resources page: outside links for learning and practice.
    The links come from resources/lessons/resources.php, the Handbook chapters per island from pathway.php ('read').
    {!! !!} prints their text as HTML (for <b> and <code>). That is safe only because
    those files are written by us in the repo, never typed in by users.
--}}
@section('content')
    <div class="mb-4">
        <span class="kicker">Keep sailing</span>
        <h1 class="mt-2">Resources</h1>
        <p class="text-body-secondary mb-0">
            Free books, past contest problems and online judges, for after the lessons or alongside them.
            Links open in a new tab.
        </p>
    </div>

    @foreach ($groups as $group)
        <section id="{{ $group['id'] }}" class="card p-4 mb-4" aria-labelledby="{{ $group['id'] }}-title">
            <h2 class="h4 mb-1" id="{{ $group['id'] }}-title">{{ $group['title'] }}</h2>
            <p class="text-body-secondary">{!! $group['about'] !!}</p>

            <div class="d-grid gap-3">
                @foreach ($group['links'] as $link)
                    <div class="resource-link">
                        <a class="fw-bold" href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer">
                            {{ $link['title'] }}<span aria-hidden="true"> ↗</span><span class="visually-hidden"> (opens in a new tab)</span>
                        </a>
                        <p class="mb-0 mt-1">{!! $link['about'] !!}</p>
                        @if (! empty($link['notes']))
                            <ul class="resource-notes mb-0 mt-2">
                                @foreach ($link['notes'] as $note)
                                    <li>{!! $note !!}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Under the book: which chapter goes with which island --}}
            @if ($group['id'] === 'book' && $bookIslands)
                <h3 class="h6 mt-4">Read it alongside the islands</h3>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Island</th>
                                <th scope="col">Handbook</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($bookIslands as $island)
                                <tr>
                                    <td class="text-nowrap"><span class="text-body-secondary">{{ $island['number'] }}</span> {{ $island['name'] }}</td>
                                    <td>{{ $island['read'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endforeach
@endsection
