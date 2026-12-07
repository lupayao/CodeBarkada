<?php

namespace App\Http\Controllers;

use App\Services\CodeBarkadaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /** Show the member's profile with their current choices and their badges. */
    public function edit(Request $request, CodeBarkadaService $codeBarkada): View
    {
        // Older tests may have earned badges that aren't saved yet.
        $codeBarkada->syncBadges($request->user());
        $member = $request->user()->load(['typingResults', 'badges', 'lessonProgress']);

        return view('profile', [
            'member' => $member,
            'card' => $codeBarkada->crewCard($member),
            'shelf' => $codeBarkada->badgeShelf($member),
            'tracks' => $codeBarkada->tracks(),
            'colors' => $codeBarkada->botColors(),
            'sexes' => $codeBarkada->sexes(),
        ]);
    }

    /** Save a new codename, track, bot color or personal details (same rules as the welcome page). */
    public function update(Request $request, CodeBarkadaService $codeBarkada): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate($codeBarkada->profileRules($user));

        $user->update([
            'codename' => $data['codename'],
            'track' => $data['track'],
            'avatar' => $codeBarkada->botAvatar((int) $data['color']),
            'birthday' => $data['birthday'],
            'sex' => $data['sex'],
            'address' => $data['address'],
        ]);

        return redirect()->route('profile.edit')->with('status', 'Profile saved.');
    }
}
