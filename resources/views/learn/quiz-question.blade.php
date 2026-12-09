{{--
    One 🧠 Check yourself question: the question, optional code, and the choices as cards
    (Bootstrap .btn-check radios, so they work by keyboard and without JavaScript), then Check.
    Needs $question (from CodeBarkadaService::withQuizProgress), $slug (the lesson, e.g. "1-1")
    and $empty (true when Check was pressed without picking an answer).
    Output choices are printed with {{ }} so they show exactly as the program would print them.
    Once answered right, the choices are locked and the explanation shows.
--}}
<form method="POST" action="{{ route('learn.quiz', [$slug, $question['number']]) }}" id="quiz-{{ $question['number'] }}" class="card p-3 mb-3 lesson-section" data-quiz>
    @csrf
    <fieldset class="m-0" @disabled($question['right'])>
        <legend class="fs-6 mb-2">
            <span class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                <span class="kicker">Question {{ $question['number'] }} of {{ $question['total'] }}</span>
                @if ($question['right'])
                    <span class="badge tone-good">✓ {{ $question['firstRight'] ? 'Right on the first try' : 'Answered' }}</span>
                @endif
            </span>
            <span class="fw-bold">{!! $question['question'] !!}</span>
        </legend>

        @if ($question['code'])
            <div class="code-panel mb-3">
                <div class="code-panel-head">Code</div>
                <pre class="code-lines"><code>@foreach ($question['code'] as $line)<span class="code-line">{{ $line }}</span>@endforeach</code></pre>
            </div>
        @endif

        <div class="d-grid gap-2">
            @foreach ($question['choices'] as $c => $choice)
                @php($picked = $question['chosen'] === $c)
                <input type="radio" class="btn-check" name="choice" value="{{ $c }}" @checked($picked)
                       id="quiz-{{ $slug }}-{{ $question['number'] }}-{{ $c }}" autocomplete="off">
                <label for="quiz-{{ $slug }}-{{ $question['number'] }}-{{ $c }}" @class([
                    'quiz-choice',
                    'is-right' => $picked && $question['right'],
                    'is-wrong' => $picked && $question['right'] === false,
                ])>
                    <span class="quiz-letter">{{ $choice['letter'] }}</span>
                    @if ($question['output'])
                        <pre class="quiz-output">{{ $choice['text'] }}</pre>
                    @else
                        <span>{!! $choice['text'] !!}</span>
                    @endif
                    @if ($picked)
                        {{-- Said in words too, so the mark doesn't rely on color --}}
                        <span class="quiz-mark ms-auto">{{ $question['right'] ? '✓ Right' : '✗ Not this one' }}</span>
                    @endif
                </label>
            @endforeach
        </div>
    </fieldset>

    {{-- What happened at the last check --}}
    <div @class([
        'exercise-feedback mt-3 mb-0',
        'tone-good' => $question['right'],
        'tone-bad' => $question['right'] === false && ! $empty,
    ])>
        @if ($empty)
            Pick an answer first, then press Check.
        @elseif ($question['right'])
            ✓ Right!
        @elseif ($question['right'] === false)
            ✗ Not quite. Look at it again and try another answer.
        @endif
    </div>

    @if ($question['why'])
        <div class="quiz-why mt-2">💡 {!! $question['why'] !!}</div>
    @endif

    @unless ($question['right'])
        <button class="btn btn-primary mt-3" type="submit">Check</button>
    @endunless
</form>
