{{--
    ▶ Watch it run: the lesson's example, one step at a time (Step 13c).
    learn/lesson.blade.php includes it. Needs $example (the lesson's example: file name and lines),
    $steps (every step, from CodeBarkadaService::traceSteps), $current (the step to show) and $slug (e.g. "1-2").

    Every step is drawn here, and all but the current one are hidden. Without JavaScript the
    buttons are plain links that reload the page at another step. With JavaScript, public/js/tracer.js
    just shows a different step, so nothing reloads, and it adds Play / Pause and a speed choice.
--}}
<div class="tracer" data-current="{{ $current }}">
    @foreach ($steps as $step)
        <div class="tracer-step" data-step="{{ $step['number'] }}" @if ($step['number'] !== $current) hidden @endif>
            @include('learn.tracer-step', ['example' => $example, 'step' => $step, 'slug' => $slug])
        </div>
    @endforeach

    {{-- Play / Pause and the speed. Hidden until tracer.js shows them, so a page without
         JavaScript has no buttons that do nothing. The numbers are milliseconds per step. --}}
    <div class="tracer-player" hidden>
        <div class="d-flex flex-wrap align-items-center gap-2 mt-3 pt-3 border-top">
            <button type="button" class="btn btn-primary" data-tracer-play>▶ Play</button>
            <div class="btn-group tracer-speed" role="group" aria-label="Speed">
                <input type="radio" class="btn-check" name="tracer-speed" id="tracer-speed-slow" value="2000" autocomplete="off">
                <label class="btn btn-outline-light" for="tracer-speed-slow">Slow</label>
                <input type="radio" class="btn-check" name="tracer-speed" id="tracer-speed-normal" value="1200" autocomplete="off" checked>
                <label class="btn btn-outline-light" for="tracer-speed-normal">Normal</label>
                <input type="radio" class="btn-check" name="tracer-speed" id="tracer-speed-fast" value="600" autocomplete="off">
                <label class="btn btn-outline-light" for="tracer-speed-fast">Fast</label>
            </div>
        </div>
    </div>

    {{-- Hidden from sight; tracer.js puts each new step's note here so screen readers say it. --}}
    <p class="visually-hidden" aria-live="polite" data-tracer-news></p>
</div>
