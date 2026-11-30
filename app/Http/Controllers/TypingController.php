<?php

namespace App\Http\Controllers;

use App\Services\CodeBarkadaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TypingController extends Controller
{
    /**
     * Show a new passage and start the clock.
     * The passage and start time are kept in the session (on the server),
     * so a member can't change them or fake the time.
     */
    public function show(Request $request, CodeBarkadaService $codeBarkada): View
    {
        $passageKey = $codeBarkada->pickPassage();

        $request->session()->put('typing', [
            'passage' => $passageKey,
            'started_at' => now()->getTimestamp(),
        ]);

        return view('typing', [
            'passage' => $codeBarkada->typingPassages()[$passageKey],
            'results' => $request->user()->typingResults()->latest()->take(5)->get(),
        ]);
    }

    /** Score what the member typed, save it, and show a new passage. */
    public function store(Request $request, CodeBarkadaService $codeBarkada): RedirectResponse
    {
        $data = $request->validate(
            ['typed' => ['required', 'string', 'max:2000']],
            ['typed.required' => 'Type the passage before you submit.'],
        );

        // pull() reads the test and removes it, so the same test can't be sent twice.
        $test = $request->session()->pull('typing');

        if (! $test || ! isset($codeBarkada->typingPassages()[$test['passage']])) {
            return redirect()->route('typing.show')->with('status', 'That test had expired. Here is a new one.');
        }

        $seconds = now()->getTimestamp() - $test['started_at'];
        $result = $codeBarkada->recordTypingResult($request->user(), $test['passage'], $data['typed'], $seconds);

        if (! $result) {
            return redirect()->route('typing.show')->with('status', 'That was too fast to be typed by hand. Please type the passage yourself.');
        }

        return redirect()->route('typing.show')
            ->with('status', "Done! {$result->wpm} WPM at {$result->accuracy}% accuracy in {$result->duration_seconds} seconds.");
    }
}
