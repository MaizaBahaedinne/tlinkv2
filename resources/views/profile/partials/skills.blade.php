@php($shown = 8)
<section class="profile-card profile-pad">
    <div class="profile-heading">
        <h2 class="profile-title">Compétences</h2>
        @if($editable)<button type="button" class="profile-edit" aria-label="Modifier les compétences" title="Modifier les compétences" onclick="openProfileModal('modal-skills')"><i class="fa-solid fa-pen" aria-hidden="true"></i></button>@endif
    </div>
    @if($skillKeywords->isEmpty())
        <p class="mt-1 text-sm text-slate-600">Ajoute tes compétences clés.</p>
    @else
        <ul id="profile-skills" class="mt-3 flex flex-wrap gap-2">
            @foreach($skillKeywords as $skill)
                <li class="rounded-2xl bg-slate-100 px-3 py-1 text-xs font-medium leading-5 text-slate-700 [overflow-wrap:anywhere]" @if($loop->index >= $shown) data-part="skills" hidden @endif>{{ $skill }}</li>
            @endforeach
        </ul>
        @if($skillKeywords->count() > $shown)
            <button type="button" class="profile-more" data-expand="skills" data-more="Voir tout ({{ $skillKeywords->count() }})" data-less="Voir moins" aria-expanded="false" aria-controls="profile-skills">Voir tout ({{ $skillKeywords->count() }})</button>
        @endif
    @endif
</section>
