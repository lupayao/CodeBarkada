<?php

namespace App\Http\Controllers;

use App\Services\CodeBarkadaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The learning path: the voyage map and the lesson pages.
 * Which lessons are open is decided in CodeBarkadaService.
 */
class LearnController extends Controller
{
    /** The voyage map: every island, and which lessons are done, next or locked. */
    public function index(Request $request, CodeBarkadaService $codeBarkada): View
    {
        return view('learn.index', [
            'path' => $codeBarkada->learningPath($request->user()),
        ]);
    }

    /** One lesson, in the member's track (Python or C++). Locked lessons send you back to the map. */
    public function show(Request $request, CodeBarkadaService $codeBarkada, string $lesson): View|RedirectResponse
    {
        abort_unless($codeBarkada->lessonExists($lesson), 404);

        $done = $codeBarkada->doneLessons($request->user());

        if (! $codeBarkada->isLessonUnlocked($lesson, $done)) {
            return redirect()->route('learn.index')->with('status', 'That island is still ahead. Finish the lessons before it first.');
        }

        return view('learn.lesson', [
            'lesson' => $codeBarkada->lesson($lesson, $request->user()->track),
            'finished' => in_array($lesson, $done, true),
        ]);
    }

    /** "Finish lesson": save it, then sail on to the next lesson (or back to the map). */
    public function finish(Request $request, CodeBarkadaService $codeBarkada, string $lesson): RedirectResponse
    {
        abort_unless($codeBarkada->lessonExists($lesson), 404);

        if (! $codeBarkada->isLessonUnlocked($lesson, $codeBarkada->doneLessons($request->user()))) {
            return redirect()->route('learn.index')->with('status', 'That island is still ahead. Finish the lessons before it first.');
        }

        $next = $codeBarkada->finishLesson($request->user(), $lesson);

        return $next
            ? redirect()->route('learn.show', $next)->with('status', 'Lesson done! On to the next one.')
            : redirect()->route('learn.index')->with('status', 'Lesson done! You have reached the newest island. More lessons are coming soon.');
    }
}
