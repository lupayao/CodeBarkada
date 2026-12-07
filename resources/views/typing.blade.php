@extends('layouts.app')

@section('title', 'Typing test')

@section('content')
    <div class="mb-4">
        <span class="kicker">Typing · {{ $stages[$level['stage']]['name'] }} stage</span>
        <h1 class="mt-2">Level {{ $level['level'] }}</h1>
        <p class="text-body-secondary mb-0">
            Type the passage exactly, symbols and capitals included. The clock starts when this page opens.
            <a href="{{ route('typing.lesson') }}">Typing basics</a>
        </p>
    </div>

    <div class="row g-4">
        {{-- 1. The test --}}
        <div class="col-lg-8">
            {{-- What this level needs --}}
            <div class="card p-4 mb-4">
                <div class="row g-3 align-items-center">
                    <div class="col-sm-6">
                        <span class="stat-label d-block">To pass Level {{ $level['level'] }}</span>
                        <span class="fs-4 fw-bold">{{ $level['target']['wpm'] }} WPM</span>
                        <span class="text-body-secondary">at {{ $level['target']['accuracy'] }}% accuracy</span>
                    </div>
                    <div class="col-sm-6">
                        <x-stat-bar :label="$stages[$level['stage']]['name'].' stage'"
                                    :count="$level['stageStep'].' of '.$levelsPerStage" :percent="$level['stagePercent']" />
                        <div class="form-text">
                            @if ($level['nextStage'])
                                Pass {{ $level['levelsToNextStage'] }} more {{ Str::plural('level', $level['levelsToNextStage']) }} to unlock {{ $stages[$level['nextStage']]['name'] }}.
                            @else
                                The code stage never ends: passages get longer and targets keep rising.
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="card p-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="h5 mb-0">Passage</h2>
                    {{-- Filled in by typing.js; stays hidden if JavaScript is off --}}
                    <span class="badge typing-timer d-none" id="typing-timer" aria-live="off">0 s</span>
                </div>
                <p class="typing-passage" id="typing-passage">{{ $passage }}</p>

                <form method="POST" action="{{ route('typing.store') }}" novalidate>
                    @csrf
                    {{-- Keys pressed and wrong keys pressed, counted by typing.js (stay empty without JavaScript) --}}
                    <input type="hidden" name="keystrokes" id="keystrokes" value="">
                    <input type="hidden" name="mistakes" id="mistakes" value="">
                    <label class="form-label" for="typed">Your typing</label>
                    <textarea id="typed" name="typed" rows="4" maxlength="2000" required aria-describedby="typed-help"
                              autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false"
                              @class(['form-control', 'typing-box', 'is-invalid' => $errors->has('typed')])></textarea>
                    @error('typed') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text" id="typed-help">
                        It submits by itself as soon as every character is correct. Every wrong key you press
                        lowers your accuracy, even if you fix it with Backspace, so aim for clean typing. Pasting is not allowed.
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <button class="btn btn-primary" type="submit">Submit</button>
                        <a class="btn btn-outline-light" href="{{ route('typing.show') }}">New passage</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-4 d-flex flex-column gap-4">
            {{-- 2. The stages --}}
            <div class="card p-4">
                <h2 class="h5 mb-3">Stages</h2>
                <ol class="list-unstyled mb-0">
                    @foreach ($stages as $key => $stage)
                        <li @class(['d-flex gap-2 py-1', 'typing-stage-now' => $key === $level['stage']])
                            @if ($key === $level['stage']) aria-current="step" @endif>
                            <span class="text-body-secondary small typing-stage-levels">{{ $stage['levels'] }}</span>
                            <span>
                                <b>{{ $stage['name'] }}</b>
                                @if ($key === $level['stage']) <span class="badge rounded-pill tone-sun ms-1">You're here</span> @endif
                                <span class="d-block small text-body-secondary">{{ $stage['about'] }}</span>
                            </span>
                        </li>
                    @endforeach
                </ol>
            </div>

            {{-- 3. The member's latest results --}}
            <div class="card p-4">
                <h2 class="h5 mb-3">My last 5 tests</h2>
                @if ($results->isEmpty())
                    <p class="text-body-secondary mb-0">No tests yet. Your results will show here.</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr><th scope="col">Level</th><th scope="col">WPM</th><th scope="col">Acc.</th><th scope="col">Result</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($results as $result)
                                    <tr>
                                        <td>{{ $result->level ?: 'Practice' }}</td>
                                        <td>{{ $result->wpm }}</td>
                                        <td>{{ $result->accuracy }}%</td>
                                        <td>
                                            @if ($result->passed)
                                                <span class="badge rounded-pill tone-good">Passed</span>
                                            @elseif ($result->level)
                                                <span class="small text-body-secondary">Not yet</span>
                                            @else
                                                <span class="small text-body-secondary">–</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/typing.js') }}" defer></script>
@endpush
