<?php

namespace App\Http\Controllers;

use App\Services\CodeBarkadaService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CrewCardController extends Controller
{
    /** The member's own crew card as a PNG file to save and post. */
    public function download(Request $request, CodeBarkadaService $codeBarkada): StreamedResponse
    {
        $member = $request->user();
        $codeBarkada->syncBadges($member);
        $member->load(['typingResults', 'badges', 'lessonProgress']);

        $png = $codeBarkada->crewCardPng($member);

        return response()->streamDownload(fn () => print ($png), $codeBarkada->crewCardFileName($member), ['Content-Type' => 'image/png']);
    }
}
