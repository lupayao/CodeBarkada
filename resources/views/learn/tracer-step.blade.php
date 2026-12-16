{{--
    One step of ▶ Watch it run: the code, the variable boxes, the output, the note and the buttons.
    learn/tracer.blade.php draws one of these for every step and hides all but the current one.
    Needs $example (the lesson's example: file name and lines), $step (one step from
    CodeBarkadaService::traceSteps) and $slug (the lesson, e.g. "1-2").
    A program that reads input also gets an Input panel ($step['input']).
    The buttons are plain links (?step=3#watch), so the player works without JavaScript.
--}}
<div class="row g-3">
    {{-- The code: the line that has just run is highlighted --}}
    <div class="col-md-7">
        <div class="code-panel h-100">
            <div class="code-panel-head">{{ $example['file'] }}</div>
            <pre class="code-lines tracer-code"><code>@foreach ($example['lines'] as $line)<span @class(['code-line', 'is-running' => $loop->iteration === $step['line']])>{{ $line }}</span>@endforeach</code></pre>
        </div>
    </div>

    <div class="col-md-5 d-flex flex-column gap-3">
        {{-- Input: what the judge types. Lines already read are dimmed with a ✓, the line this step
             read is highlighted, and lines not read yet wait below. Only for programs that read input. --}}
        @if ($step['input'] !== null)
            <div class="code-panel">
                <div class="code-panel-head">Input <span class="fw-normal">· {{ $step['inputRead'] }} of {{ count($step['input']) }} lines read</span></div>
                <pre class="code-output tracer-input">@foreach ($step['input'] as $in)<span class="is-{{ $in['state'] }}">@if ($in['state'] === 'read')<span aria-hidden="true">✓ </span>@endif{{ $in['text'] }}<span class="visually-hidden">{{ ['read' => ' (read)', 'new' => ' (just read)', 'waiting' => ' (not read yet)'][$in['state']] }}</span></span>@endforeach</pre>
            </div>
        @endif

        {{-- Variables: one labeled box each. A box this step changed gets a yellow border, with its old value crossed out. --}}
        <div class="code-panel">
            <div class="code-panel-head">Variables</div>
            <div class="tracer-boxes">
                @forelse ($step['boxes'] as $box)
                    <div @class(['tracer-box', 'is-changed' => $box['changed']])>
                        <div class="tracer-box-name">{{ $box['name'] }}@if ($box['changed'])<span class="visually-hidden"> (just changed)</span>@endif</div>
                        <div class="tracer-box-value">@if ($box['was'] !== null)<s class="tracer-was"><span class="visually-hidden">was </span>{{ $box['was'] }}</s><span class="visually-hidden">, now</span> @endif{{ $box['value'] }}</div>
                    </div>
                @empty
                    <p class="tracer-empty">No variables yet.</p>
                @endforelse
            </div>
        </div>

        {{-- Output so far: a line printed by this step is highlighted --}}
        <div class="code-panel flex-grow-1">
            <div class="code-panel-head">Output</div>
            @if ($step['output'])
                <pre class="code-output tracer-output">@foreach ($step['output'] as $printed)<span @class(['is-new' => $loop->last && $step['printed']])>{{ $printed }}</span>@endforeach</pre>
            @else
                <p class="tracer-empty">Nothing printed yet.</p>
            @endif
        </div>
    </div>
</div>

{{-- What this step did, in words. --}}
<div class="tracer-note mt-3">
    @if ($step['number'] === 0)
        <div class="kicker">Ready</div>
        <p class="mb-0">Nothing has run yet. Press <b>Step ▶</b> to run the first line.</p>
    @else
        <div class="kicker">Step {{ $step['number'] }} of {{ $step['total'] }} · line {{ $step['line'] }}</div>
        <p class="mb-0">{!! $step['note'] !!}</p>
        @if ($step['forward'] === null)
            <p class="mb-0 mt-2 fw-bold text-success-emphasis">✓ The program has finished. Press <b>Restart</b> to watch it again.</p>
        @endif
    @endif
</div>

{{-- Restart / Back / Step. A button that can't be used (Back at the start, Step at the end) is turned off.
     data-go tells tracer.js (Step 13c-2) which step a button shows. --}}
<div class="d-flex flex-wrap gap-2 mt-3">
    @if ($step['back'] !== null)
        <a class="btn btn-outline-light" href="{{ route('learn.show', $slug) }}#watch" data-go="0">↺ Restart</a>
        <a class="btn btn-outline-light" href="{{ route('learn.show', ['lesson' => $slug, 'step' => $step['back']]) }}#watch" data-go="{{ $step['back'] }}">◀ Back</a>
    @else
        <a class="btn btn-outline-light disabled" role="button" aria-disabled="true">↺ Restart</a>
        <a class="btn btn-outline-light disabled" role="button" aria-disabled="true">◀ Back</a>
    @endif

    @if ($step['forward'] !== null)
        <a class="btn btn-primary" href="{{ route('learn.show', ['lesson' => $slug, 'step' => $step['forward']]) }}#watch" data-go="{{ $step['forward'] }}">Step ▶</a>
    @else
        <a class="btn btn-primary disabled" role="button" aria-disabled="true">Step ▶</a>
    @endif
</div>
