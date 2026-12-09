<?php

namespace App\Http\Controllers;

use App\Services\CodeBarkadaService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The Resources page: outside links for learning and practice (the Handbook, past NOI.PH problems, judges).
 * The links are written in resources/lessons/resources.php.
 */
class ResourcesController extends Controller
{
    public function index(Request $request, CodeBarkadaService $codeBarkada): View
    {
        // Island names follow the member's track; the adviser has none, so they get the Python names.
        return view('resources', $codeBarkada->resourcesPage($request->user()->track));
    }
}
