{{-- Écran ou bloc sans contenu : une icône, ce qui s'affichera ici, et au moins une chose à faire (boutons dans le slot). --}}
@props(['icon' => 'fa-regular fa-folder-open', 'title', 'text' => null, 'tone' => 'bg-rose-50 text-tlink-blue'])
<div {{ $attributes->class('card flex flex-col items-center gap-3 px-6 py-10 text-center') }}>
    <span class="grid h-16 w-16 place-items-center rounded-full text-2xl {{ $tone }}" aria-hidden="true"><i class="{{ $icon }}"></i></span>
    <p class="font-display text-lg font-semibold text-slate-900">{{ $title }}</p>
    @if($text)<p class="max-w-md text-sm text-slate-600">{{ $text }}</p>@endif
    @if($slot->isNotEmpty())<div class="mt-1 flex flex-wrap justify-center gap-2">{{ $slot }}</div>@endif
</div>
