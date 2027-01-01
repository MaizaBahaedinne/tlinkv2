{{-- Champ de l'éditeur : $path (pointé), $label, $max, $rows, $dir, $aria (nom complet quand le libellé ne suffit pas). --}}
<div class="field {{ $errors->has($path) ? 'has-error' : '' }}">
    <label for="f-{{ str_replace('.', '-', $path) }}">{{ $label }}</label>
    @if($rows > 1)
        <textarea id="f-{{ str_replace('.', '-', $path) }}" name="{{ $input($path) }}" rows="{{ $rows }}" maxlength="{{ $max }}" dir="{{ $dir }}" @if($aria) aria-label="{{ $aria }}" @endif>{{ $value($path) }}</textarea>
    @else
        <input id="f-{{ str_replace('.', '-', $path) }}" type="text" name="{{ $input($path) }}" value="{{ $value($path) }}" maxlength="{{ $max }}" dir="{{ $dir }}" @if($aria) aria-label="{{ $aria }}" @endif>
    @endif
    @error($path)<p class="error">{{ $message }}</p>@enderror
</div>
