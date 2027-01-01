<section id="badges" class="scroll-mt-20 rounded-3xl border border-slate-200 bg-white p-5 shadow-soft sm:p-6">
    <div class="flex items-center justify-between gap-3">
        <h2 class="font-display text-xl font-semibold text-slate-900">Badges</h2>
        @if($editable)<a href="{{ route('badges.index') }}" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-tlink-blue hover:underline">Voir les missions</a>@endif
    </div>
    <ul class="mt-4 flex flex-wrap gap-4">
        @foreach($earnedBadges as $earned)
            <li class="flex w-24 flex-col items-center gap-1 text-center">
                <x-badge-medal :badge="$earned->badge" />
                <span class="text-xs font-semibold text-slate-800">{{ $earned->badge->name }}</span>
                <span class="rounded-full border px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide {{ $earned->badge->chip() }}">{{ $earned->badge->tierLabel() }}</span>
            </li>
        @endforeach
    </ul>
</section>
