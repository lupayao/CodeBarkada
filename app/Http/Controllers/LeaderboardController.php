<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CodeBarkadaService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaderboardController extends Controller
{
    /**
     * The typing leaderboard, for members and the adviser.
     * Everyone is ranked together, whatever their grade: same levels, same rules for all.
     */
    public function index(Request $request, CodeBarkadaService $codeBarkada): View
    {
        // All members with their tests: 2 queries in total, however many members there are.
        $members = User::where('role', User::ROLE_MEMBER)
            ->with('typingResults')
            ->get();

        return view('leaderboard', [
            'board' => $codeBarkada->typingLeaderboard($members, $request->user()),
            'minAccuracy' => CodeBarkadaService::MIN_RANKED_ACCURACY,
        ]);
    }
}
