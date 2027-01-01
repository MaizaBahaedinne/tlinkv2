<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Prénom ou nom d'une personne : lettres de tous les alphabets, espaces, tirets, apostrophes et points. Ni chiffre, ni adresse web. */
class PersonName implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $name = is_string($value) ? trim($value) : '';

        if (preg_match('/^\p{L}[\p{L}\p{M}\s.\'’‘`-]*$/u', $name) !== 1 || preg_match('/www\.|\.(com|net|org|info|ru|xyz|top|site|online|shop|link|io|me)\b/iu', $name) === 1) {
            $fail('Écris ce nom avec des lettres seulement, sans chiffre ni lien.');
        }
    }
}
