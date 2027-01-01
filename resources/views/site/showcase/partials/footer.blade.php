{{-- Pied de page d'une vitrine : le projet, ses liens, ses réseaux sociaux et la Fondation qui le pilote. --}}
@php
    $email = $content['contact']['email'] ?: $site->get('contact_email');
    $phone = $content['contact']['phone'] ?: $site->get('contact_phone');
    $group = 'font-display text-lg font-bold text-white';
@endphp
<footer class="bg-brand-900 text-white/85">
    <div class="mx-auto max-w-6xl px-4">
        <div class="grid grid-cols-2 gap-x-6 gap-y-10 py-14 md:py-20 lg:gap-x-10 lg:grid-cols-[1.7fr_1fr_1fr_1.3fr]">
            <div class="col-span-2 lg:col-span-1">
                @if($logo)<img src="{{ $logo }}" alt="" class="mb-5 h-16 w-auto max-w-40 rounded-2xl bg-white object-contain p-2" loading="lazy">@endif
                <p class="font-display text-3xl font-extrabold text-white"><bdi>{{ $name }}</bdi></p>
                @if($content['tagline'] !== '')<p class="mt-3 max-w-sm leading-7">{{ $content['tagline'] }}</p>@endif
                @if($content['social'] !== [])
                    <p class="mt-7 font-semibold text-white">{{ __('showcase.footer.follow', ['name' => $name]) }}</p>
                    <ul class="mt-3 flex flex-wrap gap-2.5">
                        @foreach($content['social'] as $network => $url)
                            @php([$label, $path] = \App\Support\Showcases::NETWORKS[$network])
                            <li><a href="{{ $url }}" target="_blank" rel="noopener noreferrer me" class="showcase-social" aria-label="{{ $label }} : {{ $name }}" title="{{ $label }}"><svg viewBox="0 0 24 24" class="h-5 w-5" fill="currentColor" aria-hidden="true"><path d="{{ $path }}"/></svg></a></li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <nav aria-label="{{ __('showcase.footer.discover') }}">
                <p class="{{ $group }}">{{ __('showcase.footer.discover') }}</p>
                <ul class="showcase-footer-links mt-2">
                    @foreach(array_diff_key($sections, ['contact' => true]) as $anchor => $label)
                        <li><a href="#{{ $anchor }}">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </nav>

            <div>
                <p class="{{ $group }}">{{ __('showcase.footer.account') }}</p>
                <ul class="showcase-footer-links mt-2">
                    @if($member)
                        <li><a href="{{ \App\Support\Domains::url('app', route('profile.show', [], false)) }}">{{ __('showcase.auth.profile') }}</a></li>
                    @else
                        <li><a href="{{ $loginUrl }}">{{ __('showcase.auth.login') }}</a></li>
                        <li><a href="{{ $registerUrl }}">{{ __('showcase.auth.register') }}</a></li>
                    @endif
                </ul>
            </div>

            <div class="col-span-2 lg:col-span-1">
                <p class="{{ $group }}">{{ __('showcase.footer.contact') }}</p>
                <ul class="showcase-footer-links mt-2">
                    @if($email !== '')<li><a href="mailto:{{ $email }}" class="[overflow-wrap:anywhere]">{{ $email }}</a></li>@endif
                    @if($phone !== '')<li><a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}"><bdi dir="ltr">{{ $phone }}</bdi></a></li>@endif
                    <li><a href="#contact">{{ __('showcase.cta.contact') }}</a></li>
                </ul>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-x-8 gap-y-4 border-t border-white/20 py-7">
            <a href="{{ $foundationUrl }}" class="inline-flex min-h-11 flex-wrap items-center gap-x-4 gap-y-2" aria-label="{{ __('showcase.by') }}, {{ __('showcase.by_link') }}">
                <img src="{{ asset('logoFondation-white.webp') }}" alt="" class="h-11 w-auto" loading="lazy">
                <bdi lang="en" class="font-semibold text-white">{{ __('showcase.by') }}</bdi>
            </a>
            <a href="#top" class="inline-flex min-h-11 items-center gap-2 font-semibold text-white hover:underline">{{ __('showcase.footer.top') }} <span aria-hidden="true">↑</span></a>
        </div>
    </div>
    <div class="bg-black/25">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 px-4 py-4 text-sm">
            <p class="py-2">© {{ now()->year }} {{ __('site.name') }}. {{ __('site.footer.rights') }}</p>
            <p lang="en" dir="ltr">Made with love by <a href="https://www.persomy.com/" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center font-bold text-white underline underline-offset-4">persomy.com</a></p>
        </div>
    </div>
</footer>
