{{-- À traiter : tâches non terminées (retards d'abord) et prochaine réunion ; une seule ligne quand il n'y a rien. --}}
@php
    $meeting = $todo['meeting'];
    $link = 'inline-flex min-h-11 items-center text-sm font-semibold text-tlink-blue hover:underline';
@endphp
<section id="a-traiter" class="card p-5" aria-labelledby="todo-title">
    <div class="flex flex-wrap items-center justify-between gap-x-5">
        <h2 id="todo-title" class="font-display text-lg font-semibold text-slate-900"><i class="fa-solid fa-list-check mr-2 text-slate-400" aria-hidden="true"></i>À traiter</h2>
        <p class="flex gap-5">
            @if(\App\Support\MemberModules::isOpen('agenda'))
            <a href="{{ \App\Support\Challenges\MyTasks::url() }}" class="{{ $link }}">{{ $todo['task_count'] > $todo['tasks']->count() ? 'Voir les '.$todo['task_count'].' tâches' : 'Mes tâches' }}</a>
            <a href="{{ route('agenda.index') }}" class="{{ $link }}">Agenda</a>
            @endif
        </p>
    </div>

    @if($todo['tasks']->isEmpty() && $meeting === null)
        <p class="mt-1 text-sm text-slate-600">Rien à traiter pour le moment.</p>
    @else
        <ul class="mt-2 divide-y divide-slate-100">
            @if($meeting)
                <li class="relative flex items-center gap-3 py-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-sky-50 text-sky-700" aria-hidden="true"><i class="fa-solid fa-handshake"></i></span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs text-slate-500">Prochaine réunion</p>
                        <a href="{{ route('meetings.mine') }}" class="text-sm font-semibold text-slate-900 after:absolute after:inset-0 hover:underline">{{ $meeting->title }}</a>
                        <p class="text-xs text-slate-500">{{ ucfirst($meeting->starts_at->translatedFormat('l j F, H:i')) }}@if($place = collect([$meeting->club?->title, $meeting->location])->filter()->implode(' · ')) · {{ $place }}@endif</p>
                    </div>
                    @if($todo['awaiting_reply'])<span class="shrink-0 rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-900">Réponse attendue</span>@endif
                </li>
            @endif
            @foreach($todo['tasks'] as $task)
                <li class="relative flex items-center gap-3 py-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl {{ $task->isLate() ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700' }}" aria-hidden="true"><i class="fa-solid fa-clipboard-check"></i></span>
                    <div class="min-w-0 flex-1">
                        <a href="{{ \App\Support\Challenges\MyTasks::url($task) }}" class="text-sm font-semibold text-slate-900 after:absolute after:inset-0 hover:underline">{{ $task->label }}</a>
                        <p class="text-xs text-slate-500">{{ $task->due_at ? 'Pour le '.$task->due_at->translatedFormat('j F Y') : 'Sans échéance' }}@if($task->activity) · {{ $task->activity->title }}@endif</p>
                    </div>
                    <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold {{ $task->isLate() ? 'bg-rose-50 text-rose-700' : 'bg-slate-100 text-slate-700' }}">{{ $task->isLate() ? 'En retard' : $task->statusLabel() }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</section>
