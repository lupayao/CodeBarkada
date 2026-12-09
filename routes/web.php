<?php

use App\Http\Controllers\Adviser\CrewCardController as AdviserCrewCardController;
use App\Http\Controllers\Adviser\MemberController;
use App\Http\Controllers\CrewCardController;
use App\Http\Controllers\AdviserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LearnController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ResourcesController;
use App\Http\Controllers\TypingController;
use App\Http\Controllers\WelcomeController;
use Illuminate\Support\Facades\Route;

// Pages for visitors who are NOT signed in.
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    // At most 5 sign-in tries per minute, to stop password guessing.
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
});

// Pages for signed-in users. "auth.session" signs out other devices after a password change.
Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [PasswordController::class, 'update'])->name('password.update');

    // Everything below needs the default password changed first.
    Route::middleware('password.changed')->group(function () {
        // Member pages
        Route::middleware('role:member')->group(function () {
            // First sign-in setup: codename, track, avatar.
            Route::get('/welcome', [WelcomeController::class, 'edit'])->name('welcome.edit');
            Route::put('/welcome', [WelcomeController::class, 'update'])->name('welcome.update');

            // Everything below needs the welcome setup finished first.
            Route::middleware('profile.done')->group(function () {
                Route::get('/', [HomeController::class, 'index'])->name('home');
                Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
                Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

                // Typing speed test
                Route::get('/typing', [TypingController::class, 'show'])->name('typing.show');
                Route::post('/typing', [TypingController::class, 'store'])->name('typing.store');
                // The lesson every member reads before their first test (and can read again any time).
                Route::get('/typing/lesson', [TypingController::class, 'lesson'])->name('typing.lesson');
                Route::post('/typing/lesson', [TypingController::class, 'finishLesson'])->name('typing.lesson.finish');

                // Learning path: the voyage map, and one page per lesson ("1-2" = island 1, lesson 2).
                Route::get('/learn', [LearnController::class, 'index'])->name('learn.index');
                Route::get('/learn/{lesson}', [LearnController::class, 'show'])->where('lesson', '[0-9]+-[0-9]+')->name('learn.show');
                Route::post('/learn/{lesson}/finish', [LearnController::class, 'finish'])->where('lesson', '[0-9]+-[0-9]+')->name('learn.finish');
                // Fill in the blanks: check one exercise, or show its answer (after 2 wrong checks).
                Route::post('/learn/{lesson}/check/{exercise}', [LearnController::class, 'check'])
                    ->where(['lesson' => '[0-9]+-[0-9]+', 'exercise' => '[0-9]+'])->name('learn.check');
                Route::post('/learn/{lesson}/answer/{exercise}', [LearnController::class, 'answer'])
                    ->where(['lesson' => '[0-9]+-[0-9]+', 'exercise' => '[0-9]+'])->name('learn.answer');
                // After solving with help: empty the boxes and try again without the answer.
                Route::post('/learn/{lesson}/retry/{exercise}', [LearnController::class, 'retry'])
                    ->where(['lesson' => '[0-9]+-[0-9]+', 'exercise' => '[0-9]+'])->name('learn.retry');
                // Check yourself: answer one multiple-choice question.
                Route::post('/learn/{lesson}/quiz/{question}', [LearnController::class, 'quiz'])
                    ->where(['lesson' => '[0-9]+-[0-9]+', 'question' => '[0-9]+'])->name('learn.quiz');

                // The member's crew card as a PNG to post on social media.
                Route::get('/card.png', [CrewCardController::class, 'download'])->name('card.download');
            });
        });

        // The leaderboard: for members (after the welcome setup) and the adviser.
        Route::get('/leaderboard', [LeaderboardController::class, 'index'])->middleware('profile.done')->name('leaderboard');
        // Resources: outside links (the Handbook, past NOI.PH problems, judges). Also for both.
        Route::get('/resources', [ResourcesController::class, 'index'])->middleware('profile.done')->name('resources');

        // Adviser pages
        Route::middleware('role:adviser')->prefix('adviser')->name('adviser.')->group(function () {
            Route::get('/', [AdviserController::class, 'index'])->name('home');
            Route::get('/members', [MemberController::class, 'index'])->name('members.index');
            Route::post('/members', [MemberController::class, 'store'])->name('members.store');
            // {member} is the member's id number; Laravel looks up the User for us.
            Route::get('/members/{member}', [MemberController::class, 'show'])->name('members.show');
            Route::put('/members/{member}', [MemberController::class, 'update'])->name('members.update');
            Route::put('/members/{member}/password', [MemberController::class, 'resetPassword'])->name('members.password');
            Route::delete('/members/{member}', [MemberController::class, 'destroy'])->name('members.destroy');
            // Crew cards: everyone's in a ZIP (optionally one grade), or one member's PNG.
            Route::get('/cards', [AdviserCrewCardController::class, 'index'])->name('cards.index');
            Route::get('/members/{member}/card', [AdviserCrewCardController::class, 'show'])->name('cards.show');
        });
    });
});
