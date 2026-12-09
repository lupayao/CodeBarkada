<?php

namespace App\Http\Controllers\Adviser;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CodeBarkadaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberController extends Controller
{
    /** The member list and the "Add members" form. */
    public function index(CodeBarkadaService $codeBarkada): View
    {
        // Sorted by grade (as a number, so 7 comes before 10), then section, then last and first name.
        // Members without a grade go last.
        $members = User::where('role', User::ROLE_MEMBER)
            ->orderByRaw('grade IS NULL, CAST(grade AS UNSIGNED)')
            ->orderBy('section')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->with('typingResults')
            // Counted in the same query, not one per member: lessons finished, exercises solved, solved only with help.
            ->withCount([
                'lessonProgress as lessons_done',
                'lessonExercises as solved_count' => fn ($q) => $q->whereNotNull('solved_at'),
                'lessonExercises as help_count' => fn ($q) => $q->whereNotNull('solved_at')->whereNull('solo_at'),
            ])
            ->get();

        return view('adviser.members', [
            'members' => $members,
            'statuses' => $members->mapWithKeys(fn (User $m) => [$m->id => $codeBarkada->memberStatus($m)]),
            'bestWpm' => $members->mapWithKeys(fn (User $m) => [$m->id => $codeBarkada->bestTypingResult($m->typingResults)?->wpm]),
            'levels' => $members->mapWithKeys(fn (User $m) => [$m->id => $codeBarkada->typingLevel($m->typingResults)['reached']]),
            // Lessons finished, help rate and its flag, from the counts above.
            'learning' => $members->mapWithKeys(fn (User $m) => [$m->id => $codeBarkada->memberLearningSummary($m)]),
            'lessonsTotal' => count($codeBarkada->lessonOrder()),
            'tracks' => $codeBarkada->tracks(),
            'grades' => $codeBarkada->grades(),
            'emailDomain' => config('codebarkada.email_domain'),
        ]);
    }

    /** Add the pasted members, then come back with a summary. */
    public function store(Request $request, CodeBarkadaService $codeBarkada): RedirectResponse
    {
        $data = $request->validate([
            'members' => ['required', 'string', 'max:20000'],
            'default_password' => $codeBarkada->defaultPasswordRules(),
        ]);

        $summary = $codeBarkada->addMembers($data['members'], $data['default_password']);

        return redirect()->route('adviser.members.index')->with('status', $summary);
    }

    /** The Manage page for one member. */
    public function show(User $member, CodeBarkadaService $codeBarkada): View
    {
        abort_unless($codeBarkada->isManageable($member), 404);

        $member->load('typingResults');
        $codeBarkada->syncBadges($member);

        return view('adviser.member', [
            'member' => $member,
            'typing' => $codeBarkada->typingSummary($member->typingResults),
            'shelf' => $codeBarkada->badgeShelf($member),
            // Lessons finished, exercises solved (and with help), quiz first tries, and the help-rate flag.
            'learning' => $codeBarkada->memberLessonReport($member),
            'helpFlagPercent' => CodeBarkadaService::HELP_FLAG_PERCENT,
            'helpFlagMinSolved' => CodeBarkadaService::HELP_FLAG_MIN_SOLVED,
            'minAccuracy' => CodeBarkadaService::MIN_RANKED_ACCURACY,
            'status' => $codeBarkada->memberStatus($member),
            'tracks' => $codeBarkada->tracks(),
            'sexes' => $codeBarkada->sexes(),
            'grades' => $codeBarkada->grades(),
        ]);
    }

    /** Save the member's details (name, grade, section, birthday, sex, address). */
    public function update(Request $request, User $member, CodeBarkadaService $codeBarkada): RedirectResponse
    {
        abort_unless($codeBarkada->isManageable($member), 404);

        $member->update($request->validate($codeBarkada->memberDetailsRules()));

        return redirect()->route('adviser.members.show', $member)
            ->with('status', "Details saved for {$member->fullName()}.");
    }

    /** Give the member a new default password. */
    public function resetPassword(Request $request, User $member, CodeBarkadaService $codeBarkada): RedirectResponse
    {
        abort_unless($codeBarkada->isManageable($member), 404);

        $data = $request->validate([
            'default_password' => $codeBarkada->defaultPasswordRules(),
        ]);

        $codeBarkada->resetMemberPassword($member, $data['default_password']);

        return redirect()->route('adviser.members.index')
            ->with('status', "Password reset for {$member->fullName()}. They must change it when they next sign in.");
    }

    /** Delete the member (only when the confirm box is ticked). */
    public function destroy(Request $request, User $member, CodeBarkadaService $codeBarkada): RedirectResponse
    {
        abort_unless($codeBarkada->isManageable($member), 404);

        $request->validate([
            'confirm' => ['accepted'],
        ], [
            'confirm.accepted' => 'Tick the box to confirm.',
        ]);

        $codeBarkada->deleteMember($member);

        return redirect()->route('adviser.members.index')
            ->with('status', "{$member->fullName()} was deleted.");
    }
}
