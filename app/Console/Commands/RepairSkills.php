<?php

namespace App\Console\Commands;

use App\Models\Profile;
use App\Support\SkillList;
use Illuminate\Console\Command;

/** Recolle les compétences que l'ancien enregistrement coupait à la virgule, même entre parenthèses. Sans --apply, la commande ne fait que lister. */
class RepairSkills extends Command
{
    protected $signature = 'profiles:repair-skills {--apply : Enregistre les corrections listées}';

    protected $description = 'Liste (ou corrige avec --apply) les compétences coupées entre leurs parenthèses';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $found = 0;

        foreach (Profile::query()->whereNotNull('privacy_settings')->lazyById() as $profile) {
            $settings = is_array($profile->privacy_settings) ? $profile->privacy_settings : [];
            $before = is_array($settings['skill_keywords'] ?? null) ? array_values($settings['skill_keywords']) : [];
            $after = SkillList::repair($before);

            // Seules les listes où des morceaux ont été recollés sont concernées.
            if (count($after) >= count(array_filter($before, fn (mixed $item): bool => is_scalar($item) && trim((string) $item) !== ''))) {
                continue;
            }

            $found++;
            $this->line('Membre '.$profile->user_id);
            $this->line('  avant : '.implode(' | ', array_diff($before, $after)));
            $this->line('  après : '.implode(' | ', array_diff($after, $before)));

            if ($apply) {
                $settings['skill_keywords'] = $after;
                $profile->timestamps = false;
                $profile->forceFill(['privacy_settings' => $settings])->saveQuietly();
            }
        }

        $this->info($found.' profil(s) '.($apply ? 'corrigé(s).' : 'à corriger. Rien n’a été modifié : ajoute --apply pour enregistrer.'));

        return self::SUCCESS;
    }
}
