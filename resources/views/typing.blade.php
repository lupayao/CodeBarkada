@extends('layouts.app')

@section('title', 'Typing test')

@section('content')
    <div class="mb-4">
        <span class="kicker">Practice</span>
        <h1 class="mt-2">Typing test</h1>
        <p class="text-body-secondary mb-0">Type the passage exactly, symbols and capitals included. The clock starts when this page opens.</p>
    </div>

    <div class="row g-4">
        {{-- 1. The test --}}
        <div class="col-lg-8">
            <div class="card p-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="h5 mb-0">Passage</h2>
                    {{-- Filled in by typing.js; stays hidden if JavaScript is off --}}
                    <span class="badge typing-timer d-none" id="typing-timer" aria-live="off">0 s</span>
                </div>
                <p class="typing-passage" id="typing-passage">{{ $passage }}</p>

                <form method="POST" action="{{ route('typing.store') }}" novalidate>
                    @csrf
                    <label class="form-label" for="typed">Your typing</label>
                    <textarea id="typed" name="typed" rows="3" maxlength="2000" required
                              autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false"
                              @class(['form-control', 'typing-box', 'is-invalid' => $errors->has('typed')])></textarea>
                    @error('typed') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text">Mistakes lower both your accuracy and your speed. Pasting is not allowed.</div>

                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <button class="btn btn-primary" type="submit">Submit</button>
                        <a class="btn btn-outline-light" href="{{ route('typing.show') }}">New passage</a>
                    </div>
                </form>
            </div>
        </div>

        {{-- 2. The member's latest results --}}
        <div class="col-lg-4">
            <div class="card p-4">
                <h2 class="h5 mb-3">My last 5 tests</h2>
                @if ($results->isEmpty())
                    <p class="text-body-secondary mb-0">No tests yet. Your results will show here.</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr><th scope="col">When</th><th scope="col">WPM</th><th scope="col">Accuracy</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($results as $result)
                                    <tr>
                                        <td class="text-nowrap">{{ $result->created_at->diffForHumans() }}</td>
                                        <td>{{ $result->wpm }}</td>
                                        <td>{{ $result->accuracy }}%</td>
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
