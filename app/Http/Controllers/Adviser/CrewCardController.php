<?php

namespace App\Http\Controllers\Adviser;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CodeBarkadaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The adviser downloads members' crew cards: one at a time, or all of them in a ZIP. */
class CrewCardController extends Controller
{
    /** Every member's card (or one grade's) in a ZIP file. Only members who finished the welcome setup have a card. */
    public function index(Request $request, CodeBarkadaService $codeBarkada): BinaryFileResponse|RedirectResponse
    {
        $data = $request->validate(['grade' => ['nullable', Rule::in($codeBarkada->grades())]]);
        $grade = $data['grade'] ?? null;

        $members = User::where('role', User::ROLE_MEMBER)
            ->whereNotNull('codename')
            ->when($grade, fn ($query) => $query->where('grade', $grade))
            ->orderBy('codename')
            ->with(['typingResults', 'badges', 'lessonProgress'])
            ->get();

        if ($members->isEmpty()) {
            return redirect()->route('adviser.members.index')->with('status', 'No member cards to download yet: members get a card after their welcome setup.');
        }

        $name = 'codebarkada-cards-'.($grade ? "grade-{$grade}" : 'all').'.zip';

        return response()->download($codeBarkada->crewCardsZip($members), $name, ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend();
    }

    /** One member's card, from their Manage page. */
    public function show(User $member, CodeBarkadaService $codeBarkada): StreamedResponse
    {
        abort_unless($codeBarkada->isManageable($member) && filled($member->codename), 404);

        $codeBarkada->syncBadges($member);
        $member->load(['typingResults', 'badges', 'lessonProgress']);
        $png = $codeBarkada->crewCardPng($member);

        return response()->streamDownload(fn () => print ($png), $codeBarkada->crewCardFileName($member), ['Content-Type' => 'image/png']);
    }
}
