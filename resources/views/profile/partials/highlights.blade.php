{{-- Entreprise actuelle et établissement principal du membre, avec leur logo. --}}
@if($highlights->isNotEmpty())
    <ul class="mt-4 space-y-3" aria-label="Entreprise et établissement">
        @foreach($highlights as $highlight)
            <li class="flex items-center gap-3 text-sm text-slate-700" data-highlight="{{ $highlight['kind'] }}">
                <x-org-logo :url="$highlight['logo_url']" :name="$highlight['name']" :icon="$highlight['kind'] === 'school' ? 'fa-solid fa-graduation-cap' : 'fa-solid fa-building'" size="sm" class="!h-12 !w-12 !text-base" />
                <span class="min-w-0">
                    @if(preg_match('#^https?://#i', (string) $highlight['url']) === 1)
                        <a href="{{ $highlight['url'] }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-slate-900 underline-offset-2 hover:underline">{{ $highlight['name'] }}</a>
                    @else
                        <span class="font-semibold text-slate-900">{{ $highlight['name'] }}</span>
                    @endif
                    @if(filled($highlight['role']))<span class="block text-xs text-slate-600">{{ $highlight['role'] }}</span>@endif
                </span>
            </li>
        @endforeach
    </ul>
@endif
