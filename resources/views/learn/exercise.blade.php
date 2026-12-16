{{--
    One fill-in-the-blank exercise card. learn/lesson.blade.php shows one per exercise, and
    LearnController sends a fresh one (inside JSON) when public/js/lesson.js checks without reloading.
    Needs $exercise (from CodeBarkadaService::withExerciseProgress) and $slug (the lesson, e.g. "1-1").
    Pressing Enter in a box presses the form's first button, Check.
--}}
<form method="POST" action="{{ route('learn.check', [$slug, $exercise['number']]) }}" id="exercise-{{ $exercise['number'] }}" class="card p-3 mb-3" data-exercise @if ($exercise['last'] === 'retry') data-fresh @endif>
    @csrf
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
        <div class="kicker">Exercise {{ $exercise['number'] }} of {{ $exercise['total'] }}</div>
        @if ($exercise['solo'])
            <span class="badge tone-good">✓ Solved</span>
        @elseif ($exercise['withHelp'])
            <span class="badge tone-sky">✓ Solved with help</span>
        @elseif ($exercise['shown'])
            <span class="badge tone-sky">Answer shown</span>
        @endif
    </div>
    <p class="fw-bold mb-3">{!! $exercise['task'] !!}</p>

    <div class="row g-3 mb-3">
        <div class="col-md-7">
            <div class="code-panel">
                <div class="code-panel-head">Your code</div>
                {{-- Each line on one row: inside <pre>, every space and line break shows on screen. --}}
                <pre class="code-lines"><code>@foreach ($exercise['lines'] as $line)<span class="code-line">@foreach ($line as $piece)@isset($piece['blank'])<input type="text" name="answers[{{ $piece['blank'] }}]" value="{{ $piece['value'] }}" size="{{ $piece['size'] }}" maxlength="200" aria-label="{{ $piece['label'] }}" autocomplete="off" autocapitalize="off" spellcheck="false" @class(['code-blank', 'is-'.$piece['mark'] => $piece['mark']]) @if ($piece['mark'] === 'wrong') aria-invalid="true" @endif>@endisset{{ $piece['text'] ?? '' }}@endforeach</span>@endforeach</code></pre>
            </div>
        </div>
        <div class="col-md-5 d-flex flex-column gap-3">
            {{-- What the judge types, for exercises whose program reads input --}}
            @if ($exercise['input'] !== null)
                <div class="code-panel">
                    <div class="code-panel-head">Input</div>
                    <pre class="code-output code-input">{{ $exercise['input'] }}</pre>
                </div>
            @endif
            <div class="code-panel flex-grow-1">
                <div class="code-panel-head">It should print</div>
                <pre class="code-output">{{ $exercise['output'] }}</pre>
            </div>
        </div>
    </div>

    {{-- What happened at the last check. lesson.js reads this text out to screen readers after a check. --}}
    <p @class([
        'exercise-feedback mb-2',
        'tone-good' => $exercise['last'] === 'right',
        'tone-bad' => $exercise['last'] === 'wrong',
        'tone-sky' => in_array($exercise['last'], ['shown', 'retry'], true),
    ])>
        @switch ($exercise['last'])
            @case('right')
                @if ($exercise['withHelp'])
                    ✓ All right, solved with help. Later, try it again on your own to make it count fully.
                @else
                    ✓ All right. Well done!
                @endif
                @break
            @case('retry')
                Fresh start. Fill in the boxes without the answer, then press Check.
                @break
            @case('wrong')
                ✗ {{ $exercise['right'] }} of {{ $exercise['blanks'] }} right. Fix the red dashed boxes and check again.
                @if ($exercise['canShowAnswer']) Stuck? You can now see the answer. @endif
                @break
            @case('empty')
                Type your answers in the boxes first.
                @break
            @case('shown')
                Here is the answer. Read it line by line, then press Check.
                @break
        @endswitch
    </p>

    {{-- Hints fold open one at a time (plain <details>, no JavaScript needed) --}}
    @foreach ($exercise['hints'] as $hint)
        <details class="exercise-hint">
            <summary>💡 Hint {{ $loop->iteration }}</summary>
            <div>{!! $hint !!}</div>
        </details>
    @endforeach

    <div class="d-flex flex-wrap gap-2 mt-3">
        <button class="btn btn-primary" type="submit">Check</button>
        @if ($exercise['canShowAnswer'])
            {{-- formaction sends this same form to the "show answer" address instead --}}
            <button class="btn btn-outline-light" type="submit" formaction="{{ route('learn.answer', [$slug, $exercise['number']]) }}">Show answer</button>
        @endif
        @if ($exercise['canRetry'])
            <button class="btn btn-outline-light" type="submit" formaction="{{ route('learn.retry', [$slug, $exercise['number']]) }}">🔁 Try again on your own</button>
        @endif
    </div>
</form>
