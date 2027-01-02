{{-- Visuel d'une carte : à gauche sur mobile, en 16:9 au-dessus du texte ensuite. Sans image, les couleurs et le logo de la Fondation. --}}
<div class="relative w-32 shrink-0 self-stretch overflow-hidden {{ $class ?? 'md:aspect-video md:w-full' }}">
    @if($path)
        @php($source = \App\Support\Thumbnail::url($path, $width ?? 640))
        @if(! isset($class))
            {{-- Petite vignette du mobile : l'image entière, sur elle-même floutée, pour ne couper ni texte ni logo. --}}
            <img src="{{ $source }}" alt="" loading="lazy" decoding="async" class="absolute inset-0 h-full w-full scale-150 object-cover opacity-60 blur-lg md:hidden">
        @endif
        <img src="{{ $source }}" alt="" loading="{{ $loading ?? 'lazy' }}" decoding="async" class="absolute inset-0 h-full w-full {{ isset($class) ? 'object-cover' : 'object-contain md:object-cover' }} transition duration-200 group-hover:scale-105">
    @else
        <div class="absolute inset-0 flex items-center justify-center bg-linear-to-br from-ink via-brand-900 to-brand-800 p-4">
            <img src="{{ asset('logoFondation-white.webp') }}" alt="" loading="lazy" decoding="async" class="w-full max-w-44 object-contain">
        </div>
    @endif
</div>
