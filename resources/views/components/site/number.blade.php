@props(['value'])
{{-- Nombre animé au défilement (resources/js/site.js). <bdi> garde l'ordre des chiffres dans une page arabe ; la valeur finale est dans le HTML. --}}
<bdi dir="ltr" data-count="{{ (int) $value }}">{{ \App\Support\Seo::number((int) $value) }}</bdi>
