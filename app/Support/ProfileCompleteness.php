<?php

namespace App\Support;

use App\Models\User;

/**
 * Éléments du profil à renseigner pour finir l'intégration : photo, identité (genre, naissance, adresse, Facebook)
 * et CV (formation, compétences, langues). Les expériences restent facultatives.
 */
final class ProfileCompleteness
{
    /**
     * @return list<string>
     */
    public static function missing(User $user): array
    {
        $profile = $user->profile;
        $missing = [];

        if (blank($profile?->photo_path)) {
            $missing[] = 'une photo de profil';
        }

        if (blank($profile?->gender)) {
            $missing[] = 'ton genre';
        }

        if ($profile?->birth_date === null) {
            $missing[] = 'ta date de naissance';
        }

        if (blank($profile?->address)) {
            $missing[] = 'ton adresse';
        }

        if (blank($profile?->governorate_id)) {
            $missing[] = 'ton gouvernorat';
        }

        if (blank($profile?->delegation)) {
            $missing[] = 'ta délégation';
        }

        if (blank($profile?->facebook_url)) {
            $missing[] = 'ta page Facebook';
        }

        return [...$missing, ...MembershipRequests::missingCv($user)];
    }
}
