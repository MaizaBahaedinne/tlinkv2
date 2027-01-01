@php
    $hasGoal = $content['problem'] !== '' || $content['action'] !== '' || $content['goals'] !== [];
    $hasEvents = $upcomingEvents->isNotEmpty() || $pastEvents->isNotEmpty();
    $sections = array_filter([
        'objectif' => $hasGoal ? __('showcase.nav.goal') : null,
        'services' => $content['services'] !== [] ? __('showcase.nav.services') : null,
        'participer' => $content['steps'] !== [] ? __('showcase.nav.steps') : null,
        'evenements' => $hasEvents ? __('showcase.nav.events') : null,
        'actualites' => $news->isNotEmpty() ? __('showcase.nav.news') : null,
        'contact' => __('showcase.nav.contact'),
    ]);
    $wrap = 'mx-auto max-w-6xl px-4';
    $heading = 'font-display text-3xl font-extrabold text-ink md:text-4xl';
    $button = 'site-btn inline-flex min-h-12 items-center justify-center rounded-full px-7 py-3 font-bold';
@endphp
@extends('site.layouts.showcase', ['sections' => $sections])

@section('content')
    <section class="showcase-hero relative isolate overflow-hidden text-white">
        @if($cover)
            <img src="{{ $cover }}" alt="" class="absolute inset-0 -z-20 h-full w-full object-cover" loading="eager" decoding="async">
        @endif
        <div class="showcase-hero-overlay absolute inset-0 -z-10" aria-hidden="true"></div>
        <div class="{{ $wrap }} grid items-center gap-10 pb-16 pt-32 md:pb-24 md:pt-44 lg:grid-cols-[1.5fr_1fr]">
            <div class="min-w-0">
                <h1 class="font-display text-4xl font-extrabold leading-[1.05] [overflow-wrap:anywhere] md:text-6xl"><bdi>{{ $name }}</bdi></h1>
                <p class="mt-3 font-semibold text-white/90"><bdi lang="en">{{ __('showcase.by') }}</bdi></p>
                @if($content['tagline'] !== '')<p data-speakable class="mt-5 max-w-2xl text-lg text-white md:text-2xl">{{ $content['tagline'] }}</p>@endif
                <div class="mt-8 flex flex-wrap items-center gap-3">
                    @if($action)
                        <a href="{{ $action['url'] }}" class="{{ $button }} bg-white text-brand-900 hover:bg-brand-50">{{ $action['label'] }}</a>
                    @else
                        <span class="inline-flex min-h-12 items-center rounded-full border border-white/70 px-7 font-bold">{{ __('showcase.cta.soon') }}</span>
                    @endif
                    @if(! $member)
                        <a href="{{ $loginUrl }}" class="{{ $button }} border border-white/70 text-white hover:bg-white/10">{{ __('showcase.auth.login') }}</a>
                    @elseif(($action['url'] ?? '') !== '#contact')
                        <a href="#contact" class="{{ $button }} border border-white/70 text-white hover:bg-white/10">{{ __('showcase.cta.contact') }}</a>
                    @endif
                </div>
            </div>
            @if($logo && ! $cover)
                <div class="hidden justify-center lg:flex" aria-hidden="true">
                    <span class="grid h-72 w-72 place-items-center rounded-[3rem] bg-white p-10 shadow-2xl"><img src="{{ $logo }}" alt="" class="max-h-full max-w-full object-contain"></span>
                </div>
            @endif
        </div>
    </section>

    @if($content['figures'] !== [])
        <section class="bg-brand-50 py-12 md:py-16" aria-labelledby="t-figures">
            <div class="{{ $wrap }}">
                <h2 id="t-figures" class="sr-only">{{ __('showcase.figures.title') }}</h2>
                <dl class="grid grid-cols-2 gap-x-6 gap-y-8 md:grid-cols-4">
                    @foreach($content['figures'] as $figure)
                        @php($hasNumber = preg_match('/^(\D*)(\d[\d\s\x{00A0}\x{202F}]*?)(\D*)$/u', (string) $figure['value'], $parts) === 1)
                        <div class="flex flex-col">
                            <dt class="order-2 mt-1 font-semibold text-slate-800">{{ $figure['label'] }}</dt>
                            <dd class="order-1 font-display text-4xl font-extrabold text-brand-800 md:text-5xl"><bdi>@if($hasNumber){{ $parts[1] }}<span data-count="{{ preg_replace('/\D/u', '', $parts[2]) }}">{{ trim($parts[2]) }}</span>{{ $parts[3] }}@else{{ $figure['value'] }}@endif</bdi></dd>
                            @if(($figure['source'] ?? '') !== '')<dd class="order-3 mt-1 text-sm text-slate-600">{{ $figure['source'] }}</dd>@endif
                        </div>
                    @endforeach
                </dl>
            </div>
        </section>
    @endif

    @if($hasGoal)
        <section id="objectif" class="scroll-mt-20 py-16 md:py-24" aria-labelledby="t-goal">
            <div class="{{ $wrap }}">
                <h2 id="t-goal" class="{{ $heading }}">{{ __('showcase.goal.title') }}</h2>
                <div class="mt-8 grid gap-10 {{ $content['problem'] !== '' && $content['action'] !== '' ? 'md:grid-cols-2' : 'max-w-3xl' }}">
                    @foreach(['problem', 'action'] as $field)
                        @if($content[$field] !== '')
                            <div data-reveal>
                                <h3 class="font-display text-xl font-bold text-brand-800">{{ __('showcase.goal.'.$field) }}</h3>
                                <p @if($field === 'action') data-speakable @endif class="mt-3 whitespace-pre-line text-lg leading-8 text-slate-700">{{ $content[$field] }}</p>
                            </div>
                        @endif
                    @endforeach
                </div>
                @if($content['goals'] !== [])
                    <ul class="mt-12 grid gap-8 md:grid-cols-3">
                        @foreach($content['goals'] as $goal)
                            <li data-reveal class="border-t-4 border-brand-600 pt-5">
                                <h3 class="font-display text-xl font-bold text-ink">{{ $goal['title'] }}</h3>
                                @if($goal['text'] !== '')<p class="mt-2 leading-7 text-slate-700">{{ $goal['text'] }}</p>@endif
                                @if(is_numeric($goal['progress'] ?? null))
                                    <p class="mt-4 flex justify-between text-sm font-semibold text-slate-700"><span>{{ __('showcase.goal.progress') }}</span><span dir="ltr">{{ (int) $goal['progress'] }} %</span></p>
                                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-200" aria-hidden="true"><span class="block h-full rounded-full bg-brand-600" style="width: {{ (int) $goal['progress'] }}%"></span></div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    @endif

    @if($content['services'] !== [])
        <section id="services" class="scroll-mt-20 bg-ink py-16 text-white md:py-24" aria-labelledby="t-services">
            <div class="{{ $wrap }}">
                <h2 id="t-services" class="font-display text-3xl font-extrabold md:text-4xl">{{ __('showcase.services.title') }}</h2>
                <ul class="mt-10 grid gap-x-10 gap-y-10 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($content['services'] as $service)
                        <li data-reveal>
                            <h3 class="font-display text-xl font-bold">{{ $service['title'] }}</h3>
                            @if($service['text'] !== '')<p class="mt-2 leading-7 text-slate-300">{{ $service['text'] }}</p>@endif
                            @if($service['audience'] !== '')<p class="mt-3 text-sm font-semibold text-brand-400">{{ __('showcase.services.audience') }} : {{ $service['audience'] }}</p>@endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    @includeWhen($key === 'store' && $products->isNotEmpty(), 'site.showcase.partials.store')
    @includeWhen($key === 'academy', 'site.showcase.partials.academy')

    @if($content['steps'] !== [])
        <section id="participer" class="scroll-mt-20 py-16 md:py-24" aria-labelledby="t-steps">
            <div class="{{ $wrap }}">
                <h2 id="t-steps" class="{{ $heading }}">{{ __('showcase.steps.title') }}</h2>
                <ol class="mt-10 grid gap-8 sm:grid-cols-2 {{ count($content['steps']) === 3 ? 'lg:grid-cols-3' : 'lg:grid-cols-4' }}">
                    @foreach($content['steps'] as $step)
                        <li data-reveal>
                            <span class="grid h-12 w-12 place-items-center rounded-full bg-brand-600 font-display text-xl font-bold text-white" aria-hidden="true">{{ $loop->iteration }}</span>
                            <h3 class="mt-4 font-display text-lg font-bold text-ink">{{ $step['title'] }}</h3>
                            @if($step['text'] !== '')<p class="mt-2 leading-7 text-slate-700">{{ $step['text'] }}</p>@endif
                        </li>
                    @endforeach
                </ol>
                @if($action)<p class="mt-10"><a href="{{ $action['url'] }}" class="{{ $button }} bg-brand-600 text-white hover:bg-brand-800">{{ $action['label'] }}</a></p>@endif
            </div>
        </section>
    @endif

    @if($hasEvents)
        <section id="evenements" class="scroll-mt-20 bg-brand-50 py-16 md:py-24" aria-labelledby="t-events">
            <div class="{{ $wrap }}">
                <div class="flex flex-wrap items-end justify-between gap-x-6">
                    <h2 id="t-events" class="{{ $heading }}">{{ __('showcase.events.title') }}</h2>
                    <a href="{{ route('site.events', $scope ? ['scope' => $scope] : []) }}" class="inline-flex min-h-11 items-center font-bold text-brand-800 hover:underline">{{ __('site.projects.all_events') }}</a>
                </div>
                @foreach(['upcoming' => $upcomingEvents, 'past' => $pastEvents] as $period => $events)
                    @if($events->isNotEmpty())
                        <h3 class="mt-8 font-display text-xl font-bold text-ink">{{ __('site.events.'.$period) }}</h3>
                        <div class="mt-4 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                            @foreach($events as $event)
                                @include('site.partials.event-card', ['event' => $event])
                            @endforeach
                        </div>
                    @endif
                @endforeach
            </div>
        </section>
    @endif

    @if($news->isNotEmpty())
        <section id="actualites" class="scroll-mt-20 py-16 md:py-24" aria-labelledby="t-news">
            <div class="{{ $wrap }}">
                <div class="flex flex-wrap items-end justify-between gap-x-6">
                    <h2 id="t-news" class="{{ $heading }}">{{ __('showcase.news.title') }}</h2>
                    <a href="{{ route('site.news', $scope ? ['scope' => $scope] : []) }}" class="inline-flex min-h-11 items-center font-bold text-brand-800 hover:underline">{{ __('site.projects.all_news') }}</a>
                </div>
                <div class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach($news as $item)
                        @include('site.partials.news-card', ['item' => $item])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if($gallery !== [])
        <section class="pb-16 md:pb-24" aria-labelledby="t-gallery">
            <div class="{{ $wrap }}">
                <h2 id="t-gallery" class="{{ $heading }}">{{ __('showcase.gallery.title') }}</h2>
                <ul class="mt-8 grid grid-cols-2 gap-3 md:grid-cols-4">
                    @foreach($gallery as $photo)
                        <li><img src="{{ $photo }}" alt="{{ __('showcase.gallery.photo', ['name' => $name, 'number' => $loop->iteration]) }}" class="aspect-square w-full rounded-2xl object-cover" loading="lazy" decoding="async"></li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    @if($team !== [])
        <section class="pb-16 md:pb-24" aria-labelledby="t-team">
            <div class="{{ $wrap }}">
                <h2 id="t-team" class="{{ $heading }}">{{ __('showcase.team.title') }}</h2>
                <ul class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach($team as $person)
                        <li class="flex items-center gap-4">
                            @if($person['photo'])
                                <img src="{{ $person['photo'] }}" alt="" class="h-16 w-16 shrink-0 rounded-full object-cover" loading="lazy">
                            @else
                                <span class="grid h-16 w-16 shrink-0 place-items-center rounded-full bg-brand-100 font-display text-xl font-bold text-brand-800" aria-hidden="true">{{ mb_strtoupper(mb_substr($person['name'], 0, 1)) }}</span>
                            @endif
                            <div class="min-w-0"><p class="font-display font-bold text-ink">{{ $person['name'] }}</p><p class="text-sm text-slate-600">{{ $person['role'] }}</p></div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    @if($partners->isNotEmpty())
        <section class="pb-16 md:pb-24" aria-labelledby="t-partners">
            <div class="{{ $wrap }}">
                <h2 id="t-partners" class="{{ $heading }}">{{ __('showcase.partners.title') }}</h2>
                <ul class="mt-8 flex flex-wrap items-center gap-x-12 gap-y-8">
                    @foreach($partners as $partner)
                        <li>@if($url = $partner->safeUrl())<a href="{{ $url }}" target="_blank" rel="noopener noreferrer">@endif<img src="{{ $partner->logoUrl() }}" alt="{{ $partner->name }}" class="h-16 w-auto max-w-44 object-contain" loading="lazy">@if($url)</a>@endif</li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    @if($questions !== [])
        <section class="pb-16 md:pb-24" aria-labelledby="t-faq">
            <div class="{{ $wrap }}">
                <h2 id="t-faq" class="{{ $heading }}">{{ __('showcase.faq.title') }}</h2>
                <div class="mt-6 max-w-3xl divide-y divide-slate-200 border-y border-slate-200">
                    @foreach($questions as $item)
                        <details class="group">
                            <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 py-4 font-bold text-ink [&::-webkit-details-marker]:hidden">{{ $item['question'] }}<span class="text-2xl leading-none text-brand-600 transition group-open:rotate-45" aria-hidden="true">+</span></summary>
                            <p class="whitespace-pre-line pb-5 leading-7 text-slate-700">{{ $item['answer'] }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section id="contact" class="scroll-mt-20 bg-brand-50 py-16 md:py-24" aria-labelledby="t-contact">
        <div class="{{ $wrap }} grid gap-10 lg:grid-cols-[1fr_1.4fr]">
            <div>
                <h2 id="t-contact" class="{{ $heading }}">{{ __('showcase.contact.title') }}</h2>
                <p class="mt-4 text-lg text-slate-700">{{ __('showcase.contact.text') }}</p>
                <ul class="mt-6 font-semibold text-brand-800">
                    @if(($email = $content['contact']['email'] ?: $site->get('contact_email')) !== '')<li><a href="mailto:{{ $email }}" class="inline-flex min-h-11 items-center break-all hover:underline">{{ $email }}</a></li>@endif
                    @if(($phone = $content['contact']['phone'] ?: $site->get('contact_phone')) !== '')<li><a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" dir="ltr" class="inline-flex min-h-11 items-center hover:underline">{{ $phone }}</a></li>@endif
                </ul>
            </div>
            <div>
                @if(session('contact_sent'))<p role="status" class="mb-5 rounded-2xl bg-emerald-50 p-4 font-semibold text-emerald-800">{{ __('site.contact.sent') }}</p>@endif
                <form method="post" action="{{ route('showcase.contact', $key) }}" class="grid gap-5 rounded-3xl bg-white p-6 md:p-8">
                    @csrf
                    <input type="hidden" name="locale" value="{{ app()->getLocale() }}">
                    <div class="hidden" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                    @foreach(['name' => ['text', 120, 'name'], 'email' => ['email', 190, 'email'], 'subject' => ['text', 160, 'off']] as $field => [$type, $max, $autocomplete])
                        <div>
                            <label for="f-{{ $field }}" class="text-sm font-bold text-ink">{{ __('site.contact.'.$field) }}</label>
                            <input id="f-{{ $field }}" type="{{ $type }}" name="{{ $field }}" value="{{ old($field, $field === 'subject' ? __('showcase.contact.subject', ['name' => $name]) : '') }}" required maxlength="{{ $max }}" autocomplete="{{ $autocomplete }}" @error($field) aria-invalid="true" aria-describedby="e-{{ $field }}" @enderror class="site-input">
                            @error($field)<p id="e-{{ $field }}" class="mt-1 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                    <div>
                        <label for="f-message" class="text-sm font-bold text-ink">{{ __('site.contact.message') }}</label>
                        <textarea id="f-message" name="message" rows="5" required minlength="10" maxlength="3000" @error('message') aria-invalid="true" aria-describedby="e-message" @enderror class="site-input">{{ old('message') }}</textarea>
                        @error('message')<p id="e-message" class="mt-1 text-sm font-semibold text-red-700">{{ $message }}</p>@enderror
                    </div>
                    <button type="submit" class="{{ $button }} w-fit bg-brand-600 text-white hover:bg-brand-800">{{ __('site.contact.send') }}</button>
                </form>
            </div>
        </div>
    </section>
@endsection
