<?php

namespace App\Http\Controllers;

use App\Models\ActivityTask;
use App\Support\Challenges\MyTasks;
use App\Support\MyCalendar;
use App\Support\MyOfficeSpace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** « Agenda » : tout ce qui a une date pour le membre (tâches, formations, événements, activités, réunions), et toutes ses tâches. */
class AgendaController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        // Affectations non encore vues : mises en avant sur cette visite, puis marquées comme vues.
        $fresh = DB::table('activity_task_assignees')->where('user_id', $user->id)->whereNull('seen_at')->pluck('task_id')->map(fn ($id): int => (int) $id)->all();
        $tasks = MyTasks::for($user);
        MyTasks::markSeen($user);

        return view('agenda.index', [
            'tasks' => $tasks,
            'columns' => collect(ActivityTask::STATUSES)->map(fn (string $label, string $status) => $tasks->where('status', $status)->values()),
            'fresh' => $fresh,
            'calendar' => MyCalendar::month($user, MyCalendar::parseMonth($request->query('mois')), MyOfficeSpace::clubIds($user)),
        ]);
    }
}
