{{-- Fond d'une fiche : la couverture floutée sous un voile noir, pour que le titre et le menu se lisent sur toutes les images. --}}
@if($cover)
    <img src="{{ $cover }}" alt="" class="absolute inset-0 -z-10 h-full w-full scale-125 object-cover blur-2xl" loading="eager" decoding="async">
    <div class="absolute inset-0 -z-10 bg-black/70"></div>
@else
    <div class="absolute inset-0 -z-10 bg-linear-to-br from-ink via-brand-900 to-brand-800"></div>
@endif
