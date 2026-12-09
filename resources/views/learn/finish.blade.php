{{--
    The card at the end of a lesson: finish it, or move on if it is already finished.
    The lesson can be finished only when every exercise is solved (with help counts).
    Needs $lesson (slug, next), $finished (true/false) and $finish (CodeBarkadaService::lessonFinishState).
--}}
<div class="card p-4" id="finish" data-lesson-finish>
    @if ($finished)
        <p class="mb-3 text-success-emphasis fw-bold">✓ You finished this lesson.</p>
        <div class="d-flex flex-wrap gap-2">
            @if ($lesson['next'])
                <a class="btn btn-primary" href="{{ route('learn.show', $lesson['next']) }}">Next lesson →</a>
            @endif
            <a class="btn btn-outline-light" href="{{ route('learn.index') }}">Back to the map</a>
        </div>
    @elseif ($finish['canFinish'])
        <form method="POST" action="{{ route('learn.finish', $lesson['slug']) }}" class="m-0">
            @csrf
            <p class="mb-3">
                @if ($finish['total'])
                    🧩 All {{ $finish['total'] }} exercises solved.
                    @if ($finish['withHelp'])
                        ({{ $finish['withHelp'] }} with help: try {{ $finish['withHelp'] === 1 ? 'it' : 'them' }} again on your own anytime.)
                    @endif
                @else
                    Read everything above?
                @endif
                Mark the lesson finished to open the next one.
            </p>
            <button class="btn btn-primary" type="submit">I've finished this lesson ✓</button>
        </form>
    @else
        <p class="mb-2">🧩 <b>{{ $finish['solved'] }} of {{ $finish['total'] }} exercises solved.</b> Solve them all to finish this lesson.</p>
        <a class="btn btn-outline-light" href="#practice">Go to the exercises ↑</a>
    @endif
</div>
