<?php

namespace App\Http\Controllers;

use App\Services\CodeBarkadaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TypingController extends Controller
{
    /**
     * Show a new passage for the member's level and start the clock.
     * The passage, level, target and start time are kept in the session (on the server),
     * so a member can't change them or fake the time.
     */
    public function show(Request $request, CodeBarkadaService $codeBarkada): View|RedirectResponse
    {
        $user = $request->user();

        // First time here? Read the lesson first.
        if ($codeBarkada->needsTypingLesson($user)) {
            return redirect()->route('typing.lesson');
        }

        $results = $user->typingResults()->latest()->latest('id')->get();
        $level = $codeBarkada->typingLevel($results);
        $passage = $codeBarkada->generatePassage($level['level'], $user->track);

        $request->session()->put('typing', [
            'text' => $passage,
            'level' => $level['level'],
            'target' => $level['target'],
            'started_at' => now()->getTimestamp(),
        ]);

        return view('typing', [
            'passage' => $passage,
            'level' => $level,
            'stages' => $codeBarkada->typingStages(),
            'levelsPerStage' => CodeBarkadaService::LEVELS_PER_STAGE,
            'results' => $results->take(5),
        ]);
    }

    /** The typing lesson: posture, home row, which finger presses which key, and keyboard history. */
    public function lesson(Request $request, CodeBarkadaService $codeBarkada): View
    {
        return view('typing-lesson', [
            'firstTime' => $codeBarkada->needsTypingLesson($request->user()),
            'keyboard' => $codeBarkada->keyboardFingers(),
            'fingers' => $codeBarkada->fingerGuide(),
        ]);
    }

    /** "I've read the lesson": remember it, then open the typing test. */
    public function finishLesson(Request $request, CodeBarkadaService $codeBarkada): RedirectResponse
    {
        $codeBarkada->markTypingLessonSeen($request->user());

        return redirect()->route('typing.show')->with('status', 'Lesson done! Fingers on the home row, and let\'s type.');
    }

    /** Score what the member typed, save it, and show the next passage. */
    public function store(Request $request, CodeBarkadaService $codeBarkada): RedirectResponse
    {
        $data = $request->validate(
            [
                'typed' => ['required', 'string', 'max:2000'],
                // Counted by typing.js while typing; empty when JavaScript is off.
                'keystrokes' => ['nullable', 'integer', 'min:0', 'max:20000'],
                'mistakes' => ['nullable', 'integer', 'min:0', 'max:20000'],
            ],
            ['typed.required' => 'Type the passage before you submit.'],
        );

        // pull() reads the test and removes it, so the same test can't be sent twice.
        $test = $request->session()->pull('typing');

        if (! isset($test['text'], $test['level'], $test['target'], $test['started_at'])) {
            return redirect()->route('typing.show')->with('status', 'That test had expired. Here is a new one.');
        }

        $seconds = now()->getTimestamp() - $test['started_at'];

        return redirect()->route('typing.show')
            ->with('status', $codeBarkada->finishTypingTest(
                $request->user(), $test, $data['typed'], $seconds,
                isset($data['keystrokes']) ? (int) $data['keystrokes'] : null,
                isset($data['mistakes']) ? (int) $data['mistakes'] : null,
            ));
    }
}
