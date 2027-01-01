{{-- Membre connecté ($member) : sa photo et son nom, avec ses liens et la déconnexion. Sur une vitrine ($key), la déconnexion y ramène. --}}
@php
    $fullName = trim($member->first_name.' '.$member->last_name) ?: $member->name;
    $photo = $member->profile?->photoUrl();
@endphp
<details class="relative shrink-0" data-menu>
    <summary class="site-nav-button gap-2 border border-current/30 p-1 text-sm font-bold sm:pe-4" aria-label="{{ __('showcase.auth.signed_in') }} {{ $fullName }}">
        @if($photo)
            <img src="{{ $photo }}" alt="" class="h-9 w-9 rounded-full object-cover">
        @else
            <span class="grid h-9 w-9 place-items-center rounded-full bg-brand-600 text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($fullName, 0, 1)) }}</span>
        @endif
        <bdi class="hidden max-w-40 truncate sm:block">{{ $fullName }}</bdi>
    </summary>
    <div class="site-nav-panel absolute end-0 top-full mt-2 w-64">
        <p class="border-b border-slate-200 px-4 py-3 text-sm text-slate-600">{{ __('showcase.auth.signed_in') }}<bdi class="block truncate font-display text-base font-bold text-ink">{{ $fullName }}</bdi></p>
        <a href="{{ \App\Support\Domains::url('app', route('home', [], false)) }}" class="mt-2">{{ __('showcase.cta.open', ['name' => 'T.Link']) }}</a>
        <a href="{{ \App\Support\Domains::url('app', route('profile.show', [], false)) }}">{{ __('showcase.auth.profile') }}</a>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            @if($key)
                <input type="hidden" name="vitrine" value="{{ $key }}">
                <input type="hidden" name="langue" value="{{ app()->getLocale() }}">
            @endif
            <button type="submit">{{ __('showcase.auth.logout') }}</button>
        </form>
    </div>
</details>
