{{-- Couleur du projet ($color) : toutes les nuances en sont déduites. --}}
<meta name="theme-color" content="{{ $color }}">
<style>
    :root {
        --color-brand-600: {{ $color }};
        --color-brand-800: color-mix(in srgb, {{ $color }} 78%, #000);
        --color-brand-900: color-mix(in srgb, {{ $color }} 52%, #000);
        --color-brand-400: color-mix(in srgb, {{ $color }} 45%, #fff);
        --color-brand-100: color-mix(in srgb, {{ $color }} 13%, #fff);
        --color-brand-50: color-mix(in srgb, {{ $color }} 4%, #fff);
    }
</style>
