<?php

namespace App\Http\Controllers;

use App\Support\MyCalendar;
use App\Support\MyOfficeSpace;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** « Agenda » : tout ce qui a une date pour le membre (tâches, formations, événements, activités, réunions). */
class AgendaController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('agenda.index', [
            'calendar' => MyCalendar::month($user, MyCalendar::parseMonth($request->query('mois')), MyOfficeSpace::clubIds($user)),
        ]);
    }
}
