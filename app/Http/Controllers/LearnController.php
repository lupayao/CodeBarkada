<?php

namespace App\Http\Controllers;

use App\Services\CodeBarkadaService;
use Illuminate\Http\JsonResponse;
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
            // Each island's 📖 Handbook chapter links here.
            'handbookUrl' => CodeBarkadaService::HANDBOOK_URL,
        ]);
    }

    /**
     * One lesson, in the member's track (Python or C++). Locked lessons send you back to the map.
     * ?step=3 shows step 3 of the "Watch it run" player (its Back and Step buttons are plain links).
     */
    public function show(Request $request, CodeBarkadaService $codeBarkada, string $lesson): View|RedirectResponse
    {
        abort_unless($codeBarkada->lessonExists($lesson), 404);

        $done = $codeBarkada->doneLessons($request->user());

        if (! $codeBarkada->isLessonUnlocked($lesson, $done)) {
            return redirect()->route('learn.index')->with('status', 'That island is still ahead. Finish the lessons before it first.');
        }

        $content = $codeBarkada->lesson($lesson, $request->user()->track);
        // The fill-in-the-blank exercises, with what the member has typed and checked so far.
        $exercises = $codeBarkada->withExerciseProgress($request->user(), $lesson, $content['exercises']);

        return view('learn.lesson', [
            // Includes 'trace': every step of ▶ Watch it run (the page draws them all and shows one).
            'lesson' => $content,
            // ▶ Watch it run: the step to show first, from the address (?step=3), or step 0. Null if the lesson has no trace.
            'step' => $codeBarkada->traceStep($content['trace'], $request->integer('step')),
            'finished' => in_array($lesson, $done, true),
            'exercises' => $exercises,
            // 📖 Read more links to the Handbook.
            'handbookUrl' => CodeBarkadaService::HANDBOOK_URL,
            // 🧠 Check yourself, with the member's answers so far.
            'quiz' => $codeBarkada->withQuizProgress($request->user(), $lesson, $content['quiz']),
            // The finish card: how many exercises are solved, and whether the lesson can be finished.
            'finish' => $codeBarkada->lessonFinishState($exercises),
        ]);
    }

    /** "Check" on one exercise: mark the answers, then go back to that exercise on the lesson page. */
    public function check(Request $request, CodeBarkadaService $codeBarkada, string $lesson, int $exercise): RedirectResponse|JsonResponse
    {
        abort_unless($codeBarkada->lessonExists($lesson), 404);

        if (! $codeBarkada->isLessonUnlocked($lesson, $codeBarkada->doneLessons($request->user()))) {
            return redirect()->route('learn.index')->with('status', 'That island is still ahead. Finish the lessons before it first.');
        }

        $request->validate([
            'answers' => ['nullable', 'array', 'max:20'],
            'answers.*' => ['nullable', 'string', 'max:200'],
        ]);

        $saved = $codeBarkada->submitExercise($request->user(), $lesson, $exercise, (array) $request->input('answers', []));
        abort_if($saved === null, 404);

        return $this->exerciseReply($request, $codeBarkada, $lesson, $exercise);
    }

    /** "Show answer" (offered after 2 wrong checks): fill in the answers, then go back to that exercise. */
    public function answer(Request $request, CodeBarkadaService $codeBarkada, string $lesson, int $exercise): RedirectResponse|JsonResponse
    {
        abort_unless($codeBarkada->lessonExists($lesson), 404);

        if (! $codeBarkada->isLessonUnlocked($lesson, $codeBarkada->doneLessons($request->user()))) {
            return redirect()->route('learn.index')->with('status', 'That island is still ahead. Finish the lessons before it first.');
        }

        $saved = $codeBarkada->revealExercise($request->user(), $lesson, $exercise);
        abort_if($saved === null, 404);

        return $this->exerciseReply($request, $codeBarkada, $lesson, $exercise);
    }

    /** "Try again on your own" (after solving with help): empty the boxes, then go back to that exercise. */
    public function retry(Request $request, CodeBarkadaService $codeBarkada, string $lesson, int $exercise): RedirectResponse|JsonResponse
    {
        abort_unless($codeBarkada->lessonExists($lesson), 404);

        if (! $codeBarkada->isLessonUnlocked($lesson, $codeBarkada->doneLessons($request->user()))) {
            return redirect()->route('learn.index')->with('status', 'That island is still ahead. Finish the lessons before it first.');
        }

        $saved = $codeBarkada->retryExercise($request->user(), $lesson, $exercise);
        abort_if($saved === null, 404);

        return $this->exerciseReply($request, $codeBarkada, $lesson, $exercise);
    }

    /**
     * "Check" on one Check yourself question: save the answer, then go back to that question.
     * With JavaScript, lesson.js asks for JSON: send the question card's new HTML for it to swap in.
     */
    public function quiz(Request $request, CodeBarkadaService $codeBarkada, string $lesson, int $question): RedirectResponse|JsonResponse
    {
        abort_unless($codeBarkada->lessonExists($lesson), 404);

        if (! $codeBarkada->isLessonUnlocked($lesson, $codeBarkada->doneLessons($request->user()))) {
            return redirect()->route('learn.index')->with('status', 'That island is still ahead. Finish the lessons before it first.');
        }

        $request->validate(['choice' => ['nullable', 'integer', 'min:0', 'max:20']]);

        $saved = $codeBarkada->answerQuiz($request->user(), $lesson, $question, $request->filled('choice') ? $request->integer('choice') : null);
        abort_if($saved === null, 404);

        // Nothing picked: the card asks for an answer first.
        $empty = ! isset($saved['right']);

        if (! $request->expectsJson()) {
            $back = redirect()->to(route('learn.show', $lesson).'#quiz-'.$question);

            return $empty ? $back->with('quizEmpty', $question) : $back;
        }

        $member = $request->user();
        $quiz = $codeBarkada->withQuizProgress($member, $lesson, $codeBarkada->lesson($lesson, $member->track)['quiz']);

        return response()->json([
            'html' => view('learn.quiz-question', [
                'question' => $quiz[$question - 1],
                'slug' => $lesson,
                'empty' => $empty,
            ])->render(),
        ]);
    }

    /**
     * "Finish lesson": save it, then sail on to the next lesson (or back to the map).
     * Only once every exercise is solved; a lesson finished before stays finished.
     */
    public function finish(Request $request, CodeBarkadaService $codeBarkada, string $lesson): RedirectResponse
    {
        abort_unless($codeBarkada->lessonExists($lesson), 404);

        $done = $codeBarkada->doneLessons($request->user());

        if (! $codeBarkada->isLessonUnlocked($lesson, $done)) {
            return redirect()->route('learn.index')->with('status', 'That island is still ahead. Finish the lessons before it first.');
        }

        if (! in_array($lesson, $done, true) && ! $codeBarkada->canFinishLesson($request->user(), $lesson)) {
            return redirect()->to(route('learn.show', $lesson).'#practice')
                ->with('status', 'Solve every exercise first, then you can finish the lesson.');
        }

        $next = $codeBarkada->finishLesson($request->user(), $lesson);

        return $next
            ? redirect()->route('learn.show', $next)->with('status', 'Lesson done! On to the next one.')
            : redirect()->route('learn.index')->with('status', 'Lesson done! You have reached the newest island. More lessons are coming soon.');
    }

    /**
     * After Check, Show answer or Try again. Without JavaScript: reload the lesson page at that exercise.
     * With JavaScript, lesson.js asks for JSON: send the new HTML of the exercise card ('html')
     * and of the finish card at the end of the lesson ('finish'), for it to swap in.
     */
    private function exerciseReply(Request $request, CodeBarkadaService $codeBarkada, string $lesson, int $exercise): RedirectResponse|JsonResponse
    {
        if (! $request->expectsJson()) {
            return redirect()->to(route('learn.show', $lesson).'#exercise-'.$exercise);
        }

        $member = $request->user();
        $content = $codeBarkada->lesson($lesson, $member->track);
        $exercises = $codeBarkada->withExerciseProgress($member, $lesson, $content['exercises']);

        return response()->json([
            'html' => view('learn.exercise', [
                'exercise' => $exercises[$exercise - 1],
                'slug' => $lesson,
            ])->render(),
            'finish' => view('learn.finish', [
                'lesson' => $content,
                'finished' => in_array($lesson, $codeBarkada->doneLessons($member), true),
                'finish' => $codeBarkada->lessonFinishState($exercises),
            ])->render(),
        ]);
    }
}
