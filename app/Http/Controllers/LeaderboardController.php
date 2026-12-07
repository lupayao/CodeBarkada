<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CodeBarkadaService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaderboardController extends Controller
{
    /** The typing leaderboard, for members and the adviser. ?grade=9 shows one grade only. */
    public function index(Request $request, CodeBarkadaService $codeBarkada): View
    {
        // An unknown grade (e.g. ?grade=99) just shows everyone.
        $grade = in_array($request->query('grade'), $codeBarkada->grades(), true) ? $request->query('grade') : null;

        // All members (of the chosen grade) with their tests: 2 queries in total, however many members there are.
        $members = User::where('role', User::ROLE_MEMBER)
            ->when($grade, fn ($query) => $query->where('grade', $grade))
            ->with('typingResults')
            ->get();

        return view('leaderboard', [
            'board' => $codeBarkada->typingLeaderboard($members, $request->user()),
            'grades' => $codeBarkada->grades(),
            'grade' => $grade,
            'minAccuracy' => CodeBarkadaService::MIN_RANKED_ACCURACY,
        ]);
    }
}
