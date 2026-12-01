<?php

namespace App\Http\Controllers;

use App\Services\CodeBarkadaService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Show the member home page: crew card and progress dashboard.
     * Laravel hands us the service automatically (we just ask for it in the brackets).
     */
    public function index(Request $request, CodeBarkadaService $codeBarkada): View
    {
        $codeBarkada->syncBadges($request->user());
        $member = $request->user()->load(['typingResults', 'badges', 'lessonProgress']);

        return view('home', [
            'member' => $member,
            'tagline' => $codeBarkada->tagline(),
            'card' => $codeBarkada->crewCard($member),
            'dash' => $codeBarkada->memberDashboard($member),
        ]);
    }
}
