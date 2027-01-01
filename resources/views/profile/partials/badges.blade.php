<section id="badges" class="profile-card profile-pad scroll-mt-24">
    <h2 class="profile-title">Badges</h2>
    <ul class="mt-3 grid grid-cols-[repeat(auto-fill,minmax(5.5rem,1fr))] gap-3">
        @foreach($earnedBadges as $earned)
            <li class="flex flex-col items-center gap-1 text-center">
                <x-badge-medal :badge="$earned->badge" />
                <span class="text-xs font-semibold text-slate-800">{{ $earned->badge->name }}</span>
                <span class="rounded-full border px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide {{ $earned->badge->chip() }}">{{ $earned->badge->tierLabel() }}</span>
            </li>
        @endforeach
    </ul>
    @if($editable)<a href="{{ route('badges.index') }}" class="profile-more">Voir les missions</a>@endif
</section>
