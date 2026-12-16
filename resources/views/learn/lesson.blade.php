@extends('layouts.app')

@section('title', $lesson['title'])

{{--
    One lesson page. The text comes from resources/lessons/<slug>.php, already in the member's track.
    {!! !!} prints the lesson text as HTML (for <code> and <b>). That is safe only because
    the lesson files are written by us in the repo, never typed in by users.
--}}
@section('content')
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('learn.index') }}">Learning path</a></li>
            <li class="breadcrumb-item active" aria-current="page">Island {{ $lesson['island']['number'] }} · {{ $lesson['island']['name'] }}</li>
        </ol>
    </nav>

    <div class="row g-4">
        <div class="col-lg-8">
            {{-- What this lesson is about --}}
            <div class="card p-4 mb-4">
                <div class="kicker">
                    Island {{ $lesson['island']['number'] }} · Lesson {{ $lesson['number'] }} of {{ $lesson['island']['lessons'] }}
                    · about {{ $lesson['minutes'] }} min
                </div>
                <h1 class="h2 mb-2">{{ $lesson['title'] }}</h1>
                <p class="lead mb-3">{!! $lesson['intro'] !!}</p>
                <p class="mb-0 d-flex flex-wrap align-items-center gap-2">
                    <span class="badge tone-sun">{{ $lesson['track'] }}</span>
                    <span class="text-body-secondary"><b>Goal:</b> {{ $lesson['goal'] }}</span>
                </p>
            </div>

            {{-- 1. The example program: watch it run step by step (learn/tracer.blade.php),
                 or, for a lesson without a 'trace', just the code and what it prints. --}}
            <section id="watch" class="lesson-section mb-4">
                @if ($step)
                    <h2 class="h4 mb-2"><span class="lesson-num">{{ $lesson['sections']['watch']['number'] }}</span>{{ $lesson['sections']['watch']['title'] }}</h2>
                    <p class="text-body-secondary">Press <b>Step</b> to run the program one line at a time. The yellow line has just run; the boxes and the output show what it did.</p>
                    @include('learn.tracer', ['example' => $lesson['example'], 'steps' => $lesson['trace'], 'current' => $step['number'], 'slug' => $lesson['slug']])
                @else
                    <h2 class="h4 mb-3"><span class="lesson-num">{{ $lesson['sections']['watch']['number'] }}</span>{{ $lesson['sections']['watch']['title'] }}</h2>
                    <div class="row g-3">
                        <div class="col-md-7">
                            <div class="code-panel">
                                <div class="code-panel-head">{{ $lesson['example']['file'] }}</div>
                                {{-- One span per line, so CSS can number the lines --}}
                                <pre class="code-lines"><code>@foreach ($lesson['example']['lines'] as $line)<span class="code-line">{{ $line }}</span>@endforeach</code></pre>
                            </div>
                        </div>
                        <div class="col-md-5 d-flex flex-column gap-3">
                            @if ($lesson['example']['input'] !== null)
                                <div class="code-panel">
                                    <div class="code-panel-head">Input</div>
                                    <pre class="code-output code-input">{{ $lesson['example']['input'] }}</pre>
                                </div>
                            @endif
                            <div class="code-panel flex-grow-1">
                                <div class="code-panel-head">Output</div>
                                <pre class="code-output">{{ $lesson['example']['output'] }}</pre>
                            </div>
                        </div>
                    </div>
                @endif
            </section>

            {{-- 2. Explanations: fold open one at a time (works without JavaScript) --}}
            <section id="explain" class="mb-4">
                <h2 class="h4 mb-3"><span class="lesson-num">{{ $lesson['sections']['explain']['number'] }}</span>{{ $lesson['sections']['explain']['title'] }}</h2>
                @foreach ($lesson['explain'] as $item)
                    <details class="lesson-explain" @if ($loop->first) open @endif>
                        <summary>💡 {{ $item['title'] }}</summary>
                        <div class="lesson-explain-body">{!! $item['body'] !!}</div>
                    </details>
                @endforeach
            </section>

            {{-- 3. Fill in the blanks: one card per exercise (learn/exercise.blade.php), checked on the server.
                 Works without JavaScript; public/js/lesson.js checks without reloading the page. --}}
            @if ($exercises)
                <section id="practice" class="mb-4">
                    <h2 class="h4 mb-2"><span class="lesson-num">{{ $lesson['sections']['practice']['number'] }}</span>{{ $lesson['sections']['practice']['title'] }}</h2>
                    <p class="text-body-secondary">Type the missing code in each box, then press <b>Check</b> (or Enter). Spaces at the start and end don't matter; capital letters do.</p>

                    @foreach ($exercises as $exercise)
                        @include('learn.exercise', ['exercise' => $exercise, 'slug' => $lesson['slug']])
                    @endforeach
                </section>
            @endif

            {{-- 4. Check yourself: multiple-choice questions (learn/quiz-question.blade.php).
                 It doesn't block finishing the lesson; the exercises do. --}}
            @if ($quiz)
                <section id="quiz" class="mb-4">
                    <h2 class="h4 mb-2"><span class="lesson-num">{{ $lesson['sections']['quiz']['number'] }}</span>{{ $lesson['sections']['quiz']['title'] }}</h2>
                    <p class="text-body-secondary">A few quick questions to see if it stuck. Pick one answer for each, then press <b>Check</b>. Wrong? Try another; your first answer is the one that counts for your skill profile.</p>

                    @foreach ($quiz as $question)
                        @include('learn.quiz-question', [
                            'question' => $question,
                            'slug' => $lesson['slug'],
                            // Check was pressed without picking an answer.
                            'empty' => session('quizEmpty') === $question['number'],
                        ])
                    @endforeach
                </section>
            @endif

            {{-- 5. The key points --}}
            <section id="remember" class="mb-4">
                <h2 class="h4 mb-3"><span class="lesson-num">{{ $lesson['sections']['remember']['number'] }}</span>{{ $lesson['sections']['remember']['title'] }}</h2>
                <div class="card p-3">
                    <ul class="lesson-remember mb-0">
                        @foreach ($lesson['remember'] as $point)
                            <li>{!! $point !!}</li>
                        @endforeach
                    </ul>
                </div>
            </section>

            {{-- 6. Read more in the Handbook, and Keep sailing on an island's last lesson (learn/read-more.blade.php) --}}
            @isset($lesson['sections']['more'])
                @include('learn.read-more')
            @endisset

            {{-- Hidden from sight; lesson.js puts each exercise or quiz check's result here so screen readers say it. --}}
            <p class="visually-hidden" aria-live="polite" data-exercise-news></p>

            {{-- Finish (once every exercise is solved), or move on if already finished --}}
            @include('learn.finish')
        </div>

        {{-- Side panel: jump to a part of the lesson --}}
        <aside class="col-lg-4">
            <div class="card p-3 lesson-aside">
                <h2 class="h6 text-body-secondary text-uppercase mb-2">On this page</h2>
                <ul class="list-unstyled mb-0 d-grid gap-1">
                    @foreach ($lesson['sections'] as $id => $section)
                        <li><a href="#{{ $id }}">{{ $section['number'] }} · {{ $section['title'] }}</a></li>
                    @endforeach
                </ul>
            </div>
        </aside>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/lesson.js') }}" defer></script>
    <script src="{{ asset('js/tracer.js') }}" defer></script>
@endpush
