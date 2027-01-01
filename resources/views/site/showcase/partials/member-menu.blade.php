{{-- Membre connecté ($member) : sa photo et son nom, avec ses liens et la déconnexion, qui laisse sur cette page. --}}
@php
    $fullName = trim($member->first_name.' '.$member->last_name) ?: $member->name;
    $photo = $member->profile?->photoUrl();
@endphp
<details class="relative shrink-0" data-menu>
    <summary class="flex h-11 cursor-pointer list-none items-center gap-2 rounded-full border border-slate-200 p-1 text-sm font-bold text-ink hover:bg-slate-100 sm:pe-4 [&::-webkit-details-marker]:hidden" aria-label="{{ __('showcase.auth.signed_in') }} {{ $fullName }}">
        @if($photo)
            <img src="{{ $photo }}" alt="" class="h-9 w-9 rounded-full object-cover">
        @else
            <span class="grid h-9 w-9 place-items-center rounded-full bg-brand-600 text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($fullName, 0, 1)) }}</span>
        @endif
        <bdi class="hidden max-w-40 truncate sm:block">{{ $fullName }}</bdi>
    </summary>
    <div class="absolute end-0 z-50 mt-2 w-64 rounded-2xl border border-slate-200 bg-white p-2 shadow-xl">
        <p class="border-b border-slate-200 px-4 py-3 text-sm text-slate-600">{{ __('showcase.auth.signed_in') }}<bdi class="block truncate font-display text-base font-bold text-ink">{{ $fullName }}</bdi></p>
        <a href="{{ \App\Support\Domains::url('app', route('profile.show', [], false)) }}" class="mt-2 block rounded-xl px-4 py-3 font-semibold text-slate-700 hover:bg-brand-50">{{ __('showcase.auth.profile') }}</a>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <input type="hidden" name="vitrine" value="{{ $key }}">
            <input type="hidden" name="langue" value="{{ $locale }}">
            <button type="submit" class="block w-full cursor-pointer rounded-xl px-4 py-3 text-start font-semibold text-slate-700 hover:bg-brand-50">{{ __('showcase.auth.logout') }}</button>
        </form>
    </div>
</details>
