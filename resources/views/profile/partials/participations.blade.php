{{-- Participations : événements et activités passés. Les autres membres ne voient que les présences confirmées, si le membre ne les masque pas. --}}
@php
    use App\Support\FrenchDate;

    $limit = 5;
@endphp
<section class="profile-card profile-pad" aria-labelledby="participations-title">
    <h2 id="participations-title" class="profile-title">Participations</h2>
    @if($participations->isEmpty())
        <p class="mt-1 text-sm text-slate-600">Les événements et activités auxquels tu participes apparaîtront ici. <a href="{{ route('agenda.index') }}" class="inline-flex min-h-11 items-center font-semibold text-slate-900 underline underline-offset-2">Voir l’agenda</a></p>
    @else
        @if($editable)
            <form method="post" action="{{ route('profile.update') }}" class="mt-1 flex flex-wrap items-center gap-x-3 text-sm text-slate-600">
                @csrf
                @method('PATCH')
                <input type="hidden" name="section" value="participations">
                <input type="hidden" name="hidden" value="{{ $participationsHidden ? 0 : 1 }}">
                <span><i class="fa-solid {{ $participationsHidden ? 'fa-eye-slash' : 'fa-eye' }} mr-1.5 text-xs" aria-hidden="true"></i>{{ $participationsHidden ? 'Masquées aux autres membres.' : 'Les autres membres voient tes présences confirmées.' }}</span>
                <button type="submit" class="profile-more">{{ $participationsHidden ? 'Les rendre visibles' : 'Les masquer' }}</button>
            </form>
        @endif
        <ul class="profile-list">
            @foreach($participations as $row)
                <li class="relative flex gap-3" @if($loop->index >= $limit) data-part="participations" hidden @endif>
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-slate-100 text-slate-600" aria-hidden="true"><i class="fa-solid {{ $row['kind'] === 'Événement' ? 'fa-calendar-days' : 'fa-people-group' }}"></i></span>
                    <div class="min-w-0 flex-1 text-sm [overflow-wrap:anywhere]">
                        <p class="font-semibold text-slate-900">@if($row['url'])<a href="{{ $row['url'] }}" class="after:absolute after:inset-0 hover:underline">{{ $row['title'] }}</a>@else{{ $row['title'] }}@endif</p>
                        <p class="text-xs text-slate-600">{{ $row['kind'] }} · {{ FrenchDate::day($row['date']->toDateString()) }}@if($row['place'] !== '') · {{ $row['place'] }}@endif</p>
                        @if($row['attended'])
                            <p class="mt-1 text-xs font-semibold text-emerald-800"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Présence confirmée</p>
                        @else
                            <p class="mt-1 text-xs text-slate-600">Inscription seulement, visible uniquement par toi</p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
        @if($participations->count() > $limit)
            <button type="button" class="profile-more" data-expand="participations" data-more="Voir tout ({{ $participations->count() }})" data-less="Voir moins" aria-expanded="false">Voir tout ({{ $participations->count() }})</button>
        @endif
    @endif
</section>
