{{-- Apparence de l'application : clair, sombre ou comme l'appareil. Le choix est gardé sur cet appareil (voir layouts/base). --}}
<fieldset class="my-1 border-y border-slate-100 px-3 py-2.5" data-theme-choice>
    <legend class="float-left mb-1.5 w-full text-xs font-semibold text-slate-500">Apparence</legend>
    <div class="clear-both grid grid-cols-3 gap-1 rounded-xl bg-slate-100 p-1">
        @foreach(['light' => ['Clair', 'fa-regular fa-sun'], 'dark' => ['Sombre', 'fa-regular fa-moon'], 'auto' => ['Auto', 'fa-solid fa-circle-half-stroke']] as $value => [$label, $icon])
            <button type="button" data-theme-value="{{ $value }}" aria-pressed="{{ $value === 'light' ? 'true' : 'false' }}"
                    class="flex min-h-11 flex-col items-center justify-center gap-1 rounded-lg text-xs font-semibold text-slate-600 aria-pressed:bg-white aria-pressed:text-tlink-blue aria-pressed:shadow-sm">
                <i class="{{ $icon }}" aria-hidden="true"></i>{{ $label }}
            </button>
        @endforeach
    </div>
</fieldset>
<script>
    (function () {
        var buttons = document.querySelectorAll('[data-theme-value]');
        function mark() {
            var current = window.tlinkTheme.get();
            buttons.forEach(function (button) { button.setAttribute('aria-pressed', button.dataset.themeValue === current ? 'true' : 'false'); });
        }
        buttons.forEach(function (button) { button.addEventListener('click', function () { window.tlinkTheme.set(button.dataset.themeValue); mark(); }); });
        mark();
    })();
</script>
