<?php

namespace App\Support;

use App\Models\AcademyEnrollment;
use App\Models\Company;
use App\Models\Institution;
use App\Models\MandateParticipation;
use App\Models\Membership;
use App\Models\OrgAssignment;
use App\Models\OrgNode;
use App\Models\Profile;
use App\Support\Academy\AcademySettings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Relie les expériences d'un profil aux bases de la plateforme, pour y afficher leurs logos :
 *  - entreprise (expérience pro) : sélectionnée dans la base si elle existe, sinon créée ;
 *  - école (formation) : retrouvée parmi les établissements de la plateforme (jamais créée) ;
 *  - club (expérience associative) : retrouvé parmi les clubs.
 * Les profils gardent le nom saisi (texte libre) ; le lien (`company_id`, `school_id`, `club_id`) ne sert qu'à retrouver le logo.
 */
class ProfileOrganizations
{
    /** Libellé du rôle d'une adhésion (types hérités inclus) ; un type inconnu est affiché lisiblement, sans tiret bas. */
    private const MEMBERSHIP_TYPES = [
        'member' => 'Membre', 'president' => 'Président(e)', 'coordinator' => 'Coordinateur', 'vice_president' => 'Vice-président(e)',
        'responsible' => 'Responsable', 'assistant' => 'Assistant(e)', 'manager' => 'Manager', 'project_manager' => 'Project Manager',
        'advisor' => 'Conseiller', 'executive_manager' => 'Exécutif manager', 'tunifan' => 'TuniFan',
    ];

    /** @var Collection<int, OrgNode>|null */
    private ?Collection $clubs = null;

    /** Clé de comparaison : « Esprit », « ESPRIT » et « esprit » désignent la même organisation. */
    public static function key(string $name): string
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');

        return Str::slug($name) ?: ($name === '' ? '' : 'x-'.md5(mb_strtolower($name)));
    }

    /** @return array<int, string> */
    public function companyOptions(): array
    {
        return Company::query()->orderBy('name')->pluck('name')->all();
    }

    /** @return array<int, string> */
    public function schoolOptions(): array
    {
        return Institution::query()->where('is_active', true)->orderBy('name')->pluck('name')->all();
    }

    /** @return array<int, string> */
    public function clubOptions(): array
    {
        return $this->clubs()->pluck('title')->filter()->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)->values()->all();
    }

    /** Entreprise de la base portant ce nom ; créée si elle n'existe pas. */
    public function resolveCompany(string $name, ?int $creatorId = null): ?Company
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
        $slug = self::key($name);

        if ($slug === '') {
            return null;
        }

        return Company::query()->firstOrCreate(['slug' => $slug], ['name' => Str::limit($name, 160, ''), 'created_by' => $creatorId]);
    }

    /** Établissement de la plateforme portant ce nom. */
    public function findSchool(string $name): ?Institution
    {
        $key = self::key($name);

        return $key === '' ? null : Institution::query()->where('slug', $key)->first();
    }

    /** Club portant ce nom (celui qui a un logo est préféré). */
    public function findClub(string $name): ?OrgNode
    {
        $key = self::key($name);

        if ($key === '') {
            return null;
        }

        // « ESPRIT » retrouve « Club Tunivisions ESPRIT » : les clubs University / High School portent ce préfixe.
        $keys = [$key, self::key(OrgNode::clubTitle($name))];
        $matches = $this->clubs()->filter(fn (OrgNode $node): bool => in_array(self::key((string) $node->title), $keys, true));

        return $matches->first(fn (OrgNode $node): bool => $node->logoUrl() !== null || $node->institution?->logoUrl() !== null) ?? $matches->first();
    }

    /**
     * Ajoute `company_id`, `school_id` et `club_id` aux lignes des sections du profil.
     *
     * @param  array<string, mixed>  $settings  contenu de `privacy_settings`
     * @return array<string, mixed>
     */
    public function link(array $settings, ?int $creatorId = null): array
    {
        $sections = [
            'professional_experiences' => ['company', 'company_id', fn (string $name): ?int => $this->resolveCompany($name, $creatorId)?->id],
            'educations' => ['school', 'school_id', fn (string $name): ?int => $this->findSchool($name)?->id],
            'associative_experiences' => ['club_name', 'club_id', fn (string $name): ?int => $this->findClub($name)?->id],
        ];

        foreach ($sections as $section => [$nameKey, $idKey, $resolve]) {
            if (! isset($settings[$section]) || ! is_array($settings[$section])) {
                continue;
            }

            $settings[$section] = array_map(function (array $row) use ($nameKey, $idKey, $resolve): array {
                $name = trim((string) ($row[$nameKey] ?? ''));
                $row[$idKey] = $name === '' ? null : $resolve($name);

                return $row;
            }, $settings[$section]);
        }

        return $settings;
    }

    /**
     * Ajoute `logo_url` à chaque ligne d'une section ; le lien enregistré prime, à défaut on retrouve l'organisation par son nom.
     *
     * @param  iterable<int, array<string, mixed>>  $rows
     * @param  'company'|'school'|'club'  $type
     * @return Collection<int, array<string, mixed>>
     */
    public function withLogos(iterable $rows, string $type): Collection
    {
        $rows = collect($rows)->values();
        [$nameKey, $idKey] = match ($type) {
            'company' => ['company', 'company_id'],
            'school' => ['school', 'school_id'],
            default => ['club_name', 'club_id'],
        };

        if ($type === 'company') {
            $ids = $rows->pluck($idKey)->filter()->map(fn ($id): int => (int) $id)->all();
            $slugs = $rows->map(fn (array $row): string => self::key((string) ($row[$nameKey] ?? '')))->filter()->all();
            $companies = Company::query()->whereIn('id', $ids)->orWhereIn('slug', $slugs)->get();

            return $rows->map(function (array $row) use ($companies, $nameKey, $idKey): array {
                $company = $companies->firstWhere('id', (int) ($row[$idKey] ?? 0))
                    ?? $companies->firstWhere('slug', self::key((string) ($row[$nameKey] ?? '')));
                $row['logo_url'] = $company?->logoUrl();
                $row['url'] = $company?->safeUrl();

                return $row;
            });
        }

        if ($type === 'school') {
            $ids = $rows->pluck($idKey)->filter()->map(fn ($id): int => (int) $id)->all();
            $slugs = $rows->map(fn (array $row): string => self::key((string) ($row[$nameKey] ?? '')))->filter()->all();
            $institutions = Institution::query()->with(['parent:id,name', 'governorate:id,name'])
                ->where(fn ($query) => $query->whereIn('id', $ids)->orWhereIn('slug', $slugs))->get();

            return $rows->map(function (array $row) use ($institutions, $nameKey, $idKey): array {
                $institution = $institutions->firstWhere('id', (int) ($row[$idKey] ?? 0))
                    ?? $institutions->firstWhere('slug', self::key((string) ($row[$nameKey] ?? '')));
                $row['logo_url'] = $institution?->logoUrl();
                $row['url'] = $institution?->safeUrl();
                $row['info'] = $institution?->summary();

                return $row;
            });
        }

        return $rows->map(function (array $row) use ($nameKey, $idKey): array {
            $club = $this->clubs()->firstWhere('id', (int) ($row[$idKey] ?? 0)) ?? $this->findClub((string) ($row[$nameKey] ?? ''));
            $row['logo_url'] = $club?->logoUrl() ?? $club?->institution?->logoUrl();
            $row['url'] = null;
            $row['info'] = $club ? collect([$club->governorate?->name, $club->institution?->name])->filter()->implode(' · ') : null;

            return $row;
        });
    }

    /**
     * Sections d'un profil prêtes à afficher (logos inclus), pour la page du membre et celle de ses pairs.
     *
     * @return array<string, Collection<int, mixed>>
     */
    public function sections(Profile $profile): array
    {
        $settings = is_array($profile->privacy_settings) ? $profile->privacy_settings : [];
        // `_i` garde la position enregistrée de chaque ligne : l'affichage est trié, la suppression vise l'enregistrement.
        $indexed = fn (mixed $rows): Collection => collect($rows)->values()->map(fn (mixed $row, int $i): mixed => is_array($row) ? $row + ['_i' => $i] : $row);
        $experiences = $this->newestFirst($this->withLogos($indexed($settings['professional_experiences'] ?? []), 'company'));
        $educations = $this->newestFirst($this->withLogos($indexed($settings['educations'] ?? []), 'school'));

        // En-tête du profil : entreprise actuelle (poste sans date de fin, sinon le premier) et établissement principal.
        $current = $experiences->first(fn (array $row): bool => blank($row['end_date'] ?? null) && filled($row['company'] ?? null))
            ?? $experiences->first(fn (array $row): bool => filled($row['company'] ?? null));
        $school = $educations->first(fn (array $row): bool => filled($row['school'] ?? null));

        return [
            'highlights' => collect([
                $current ? ['kind' => 'company', 'name' => $current['company'], 'role' => $current['role'] ?? null, 'logo_url' => $current['logo_url'], 'url' => $current['url'] ?? null, 'info' => null] : null,
                $school ? ['kind' => 'school', 'name' => $school['school'], 'role' => $school['diploma_name'] ?? null, 'logo_url' => $school['logo_url'], 'url' => $school['url'] ?? null, 'info' => $school['info'] ?? null] : null,
            ])->filter()->values(),
            'professionalExperiences' => $experiences,
            'educations' => $educations,
            'certifications' => $indexed($settings['certifications'] ?? []),
            'associativeExperiences' => $this->newestFirst($this->withLogos($indexed($settings['associative_experiences'] ?? []), 'club')),
            'foundationMemberships' => $profile->user_id ? $this->foundationMemberships((int) $profile->user_id) : collect(),
            'academyCertificates' => $profile->user_id ? $this->academyCertificates((int) $profile->user_id) : collect(),
            'skillKeywords' => collect($settings['skill_keywords'] ?? [])->values(),
            'languageItems' => collect($settings['languages'] ?? [])->values(),
        ];
    }

    /**
     * Adhésions validées du membre, ajoutées automatiquement à ses expériences associatives :
     * adhésions approuvées dans un club, mais aussi hors club (fondation, chapitre, projet — avec ou sans bloc précis),
     * et participations acceptées à d'anciens mandats. Les demandes en attente ou refusées n'apparaissent pas.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function foundationMemberships(int $userId): Collection
    {
        return $this->newestFirst($this->validatedRecords($userId)->unique('key')->values());
    }

    /**
     * Les mêmes adhésions et participations, regroupées par structure avec tous leurs mandats, et les postes occupés ou terminés.
     * Un poste porte ses propres dates : l'adhésion créée avec lui, qui commence au début du mandat, s'affiche comme une adhésion.
     *
     * @return Collection<int, array{name: string, logo_url: ?string, info: ?string, kind_label: string, entries: Collection<int, array{role: string, department: ?string, period: string, mandates: list<string>}>}>
     */
    public function structures(int $userId): Collection
    {
        $assignments = OrgAssignment::query()
            ->whereHas('person', fn ($query) => $query->where('user_id', $userId))
            ->whereHas('node', fn ($query) => $query->where('kind', 'position'))
            ->with('node')->orderBy('id')->get();

        $positions = $assignments->map(function (OrgAssignment $assignment): array {
            $place = $this->placeOf($assignment->node, $this->scopeOf($assignment->node));
            $name = $place['name'] !== $assignment->node->title ? $place['name'] : 'Fondation Tunivisions';
            $pole = MyOffice::pole($assignment->node);

            return [
                'club_name' => $name,
                'role' => $assignment->node->title,
                'department' => $pole !== $name ? $pole : null,
                // Sans date saisie, le poste commence le jour où il a été attribué.
                'start_date' => ($assignment->starts_at ?? $assignment->created_at)?->toDateString(),
                'end_date' => $assignment->ends_at?->toDateString(),
                'mandate' => null,
                'position' => true,
                'current' => $assignment->ends_at === null || ! $assignment->ends_at->endOfDay()->isPast(),
                'logo_url' => $place['logo_url'],
                'info' => $place['info'],
                'kind_label' => $place['kind_label'],
            ];
        });

        return $this->newestFirst($positions->toBase()->concat($this->withoutRepeatedPositions($this->validatedRecords($userId), $assignments)))
            ->sortByDesc(fn (array $row): bool => $row['current'] ?? false)
            ->groupBy(fn (array $row): string => self::key($row['club_name']))
            ->map(fn (Collection $rows): array => [
                'name' => $rows[0]['club_name'],
                'logo_url' => $rows->pluck('logo_url')->filter()->first(),
                'info' => $rows->pluck('info')->filter()->first(),
                'kind_label' => $rows[0]['kind_label'],
                'entries' => $this->mergeMandates($rows),
            ])->values();
    }

    /**
     * Demandes d'adhésion en attente, refusées ou suspendues : pour le membre lui-même seulement.
     *
     * @return Collection<int, array{name: string, status: string, date: ?string}>
     */
    public function otherMemberships(int $userId): Collection
    {
        return Membership::query()->where('user_id', $userId)->where('status', '!=', 'approved')->with('node')->latest('id')->get()
            ->map(fn (Membership $membership): array => [
                'name' => $membership->node !== null || filled($membership->scope) ? $this->placeOf($membership->node, $membership->scope)['name'] : 'Fondation',
                'status' => MyOfficeSpace::membershipLabel($membership->status),
                'date' => ($membership->starts_at ?? $membership->created_at)?->toDateString(),
            ])->toBase();
    }

    /**
     * Retire ce qui répète un poste : l'adhésion qui en porte le nom redevient « Membre »,
     * la participation au même poste pendant le même mandat disparaît.
     *
     * @param  Collection<int, array<string, mixed>>  $records
     * @param  Collection<int, OrgAssignment>  $assignments
     * @return Collection<int, array<string, mixed>>
     */
    private function withoutRepeatedPositions(Collection $records, Collection $assignments): Collection
    {
        $held = $assignments->map(fn (OrgAssignment $assignment): array => [
            'id' => $assignment->node_id,
            'title' => self::key((string) $assignment->node->title),
            'first' => FrenchDate::academicYear($assignment->starts_at ?? $assignment->created_at ?? now()),
            'last' => FrenchDate::academicYear($assignment->ends_at ?? now()),
        ]);

        return $records
            ->reject(fn (array $row): bool => filled($row['mandate']) && $held->contains(fn (array $position): bool => $position['title'] === self::key($row['role'])
                && $row['start_date'] !== null && ($year = FrenchDate::academicYear(Carbon::parse($row['start_date']))) >= $position['first'] && $year <= $position['last']))
            ->map(fn (array $row): array => blank($row['mandate']) && $held->contains(fn (array $position): bool => $position['id'] === ($row['position_id'] ?? null) || $position['title'] === self::key($row['role']))
                ? ['role' => self::MEMBERSHIP_TYPES['member']] + $row
                : $row)
            ->values();
    }

    /**
     * Réunit les mandats qui se suivent avec le même rôle (et le même département) dans une structure ; une interruption ouvre une nouvelle ligne.
     *
     * @param  Collection<int, array<string, mixed>>  $rows  du plus récent au plus ancien
     * @return Collection<int, array{role: string, department: ?string, period: string, mandates: list<string>}>
     */
    private function mergeMandates(Collection $rows): Collection
    {
        $current = FrenchDate::academicYear(now());
        $groups = [];

        foreach ($rows as $row) {
            $first = filled($row['start_date']) ? FrenchDate::academicYear(Carbon::parse($row['start_date'])) : null;
            $last = match (true) {
                filled($row['end_date']) => FrenchDate::academicYear(Carbon::parse($row['end_date'])),
                // Un poste encore occupé est en cours ; une adhésion sans date de fin ne vaut que pour son mandat d'entrée.
                isset($row['position']) => $current,
                default => $first,
            };
            $period = match (true) {
                filled($row['mandate']) => FrenchDate::mandate($row['mandate']),
                isset($row['position']) => FrenchDate::exactPeriod($row['start_date'], $row['end_date']) ?: 'en cours',
                default => FrenchDate::exactMembership($row['start_date'], $row['end_date']),
            };
            $mandate = ['first' => $first, 'last' => $last, 'period' => $period];
            $same = fn (array $group): bool => $group['role'] === $row['role'] && $group['department'] === $row['department'];

            foreach ($groups as $index => $group) {
                if (! $same($group)) {
                    continue;
                }

                // Le même mandat connu deux fois (adhésion et participation) ne compte qu'une fois.
                foreach ($group['mandates'] as $known) {
                    if ($first !== null ? [$known['first'], $known['last']] === [$first, $last] : $known['period'] === $period) {
                        continue 3;
                    }
                }

                if ($first !== null && $group['first'] !== null && $last >= $group['first'] - 1) {
                    $groups[$index]['mandates'][] = $mandate;
                    $groups[$index]['first'] = min($group['first'], $first);
                    $groups[$index]['last'] = max($group['last'], $last);

                    continue 2;
                }
            }

            $groups[] = ['role' => $row['role'], 'department' => $row['department'], 'first' => $first, 'last' => $last, 'mandates' => [$mandate]];
        }

        return collect($groups)->map(fn (array $group): array => [
            'role' => $group['role'],
            'department' => $group['department'],
            'period' => count($group['mandates']) > 1 ? FrenchDate::years($group['first'], $group['last']) : $group['mandates'][0]['period'],
            'mandates' => array_column($group['mandates'], 'period'),
        ]);
    }

    /** @return Collection<int, array<string, mixed>> */
    private function validatedRecords(int $userId): Collection
    {
        $rows = Membership::query()
            ->where('user_id', $userId)->where('status', 'approved')
            ->where(fn ($query) => $query->whereNull('node_id')->orWhereHas('node'))->with('node')->get()
            ->filter(fn (Membership $membership): bool => $membership->node !== null || filled($membership->scope))
            ->map(function (Membership $membership): array {
                $place = $this->placeOf($membership->node, $membership->scope);

                return [
                    'club_name' => $place['name'],
                    'role' => self::MEMBERSHIP_TYPES[$membership->membership_type] ?? ($membership->membership_type ? ucfirst(str_replace('_', ' ', $membership->membership_type)) : 'Membre'),
                    'department' => $place['department'],
                    'start_date' => ($membership->starts_at ?? $membership->approved_at ?? $membership->created_at)?->toDateString(),
                    'end_date' => $membership->ends_at?->toDateString(),
                    'mandate' => null,
                    'position_id' => $membership->position_id,
                    'logo_url' => $place['logo_url'],
                    'info' => $place['info'],
                    'kind_label' => $place['kind_label'],
                    'key' => $place['key'].'|'.($membership->membership_type ?: 'member'),
                ];
            });

        $participations = MandateParticipation::query()
            ->where('user_id', $userId)->where('status', 'approved')
            ->where(fn ($query) => $query->whereNull('node_id')->orWhereHas('node'))->with(['node', 'mandate'])->get()
            ->filter(fn (MandateParticipation $participation): bool => $participation->node !== null || filled($participation->scope))
            ->map(function (MandateParticipation $participation): array {
                $place = $this->placeOf($participation->node, $participation->scope);
                $mandate = $participation->mandate;

                return [
                    'club_name' => $place['name'],
                    'role' => $participation->position_title ?: 'Membre',
                    'department' => $place['department'],
                    'start_date' => $mandate?->start_year ? $mandate->start_year.'-09-01' : null,
                    'end_date' => $mandate?->end_year ? $mandate->end_year.'-08-31' : null,
                    'mandate' => $mandate?->label,
                    'logo_url' => $place['logo_url'],
                    'info' => $place['info'],
                    'kind_label' => $place['kind_label'],
                    'key' => 'p'.$participation->id,
                ];
            });

        return $rows->toBase()->concat($participations);
    }

    /**
     * Certificats obtenus sur Tunivisions Academy (cours terminés), vérifiables grâce à leur code.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function academyCertificates(int $userId): Collection
    {
        $logo = AcademySettings::fileUrl('logo_path');

        return AcademyEnrollment::query()
            ->where('user_id', $userId)->whereNotNull('completed_at')->whereNotNull('certificate_code')
            ->with('course:id,title')->orderByDesc('completed_at')->orderByDesc('id')->get()
            ->filter(fn (AcademyEnrollment $enrollment): bool => $enrollment->course !== null)
            ->map(fn (AcademyEnrollment $enrollment): array => [
                'name' => $enrollment->course->title,
                'issuer' => AcademySettings::NAME,
                'date_obtained' => $enrollment->completed_at->toDateString(),
                'code' => $enrollment->certificate_code,
                'url' => route('academy.certificate', $enrollment->certificate_code),
                'logo_url' => $logo,
            ])
            ->values();
    }

    /**
     * Structure affichée pour une adhésion : le club (bloc club ou son plus proche parent club) ; à défaut
     * le périmètre (fondation, chapitre, projet) avec le bloc précis comme département.
     *
     * @return array{name: string, department: ?string, logo_url: ?string, info: ?string, kind_label: string, key: string}
     */
    private function placeOf(?OrgNode $node, ?string $scope): array
    {
        $club = $this->clubOf($node);

        if ($club !== null) {
            return [
                'name' => (string) $club->title,
                'department' => $node->kind === 'club' ? null : $node->title,
                'logo_url' => $club->logoUrl() ?? $club->institution?->logoUrl(),
                'info' => collect([$club->governorate?->name, $club->institution?->name])->filter()->implode(' · '),
                'kind_label' => 'Club',
                'key' => 'c'.$club->id,
            ];
        }

        $scopeName = filled($scope) ? (string) OrgScopes::label($scope) : (string) $node?->title;
        $logo = filled($scope) ? (OrgScopes::logos()[$scope] ?? null) : null;

        return [
            'name' => $scopeName,
            'department' => $node !== null && $node->title !== $scopeName ? $node->title : null,
            'logo_url' => $logo && Storage::disk('public')->exists($logo) ? Storage::disk('public')->url($logo) : null,
            'info' => null,
            'kind_label' => match (filled($scope) ? OrgScopes::type($scope) : null) {
                'chapter' => 'Chapitre',
                'project' => 'Projet',
                default => 'Fondation',
            },
            'key' => 's'.($scope ?? '').'n'.($node?->id ?? ''),
        ];
    }

    /** Périmètre d'un bloc : le sien, à défaut celui de son plus proche parent qui en a un. */
    private function scopeOf(?OrgNode $node): ?string
    {
        for ($guard = 0; $guard < 20 && $node !== null; $guard++) {
            if (filled($node->scope)) {
                return (string) $node->scope;
            }

            $node = $node->parent_id !== null ? OrgNode::query()->find($node->parent_id) : null;
        }

        return null;
    }

    /** Club auquel appartient un bloc : lui-même s'il en est un, sinon son plus proche parent qui en est un. */
    private function clubOf(?OrgNode $node): ?OrgNode
    {
        for ($guard = 0; $guard < 20 && $node !== null; $guard++) {
            if ($node->kind === 'club') {
                return $this->clubs()->firstWhere('id', $node->id) ?? $node->loadMissing(['institution', 'governorate']);
            }

            $node = $node->parent_id !== null ? OrgNode::query()->find($node->parent_id) : null;
        }

        return null;
    }

    /**
     * Du plus récent au plus ancien selon la date de début ; sans date de début en dernier,
     * et à date égale l'expérience en cours (sans date de fin) d'abord.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return Collection<int, array<string, mixed>>
     */
    private function newestFirst(Collection $rows): Collection
    {
        return $rows
            ->sort(function (array $a, array $b): int {
                $byStart = strcmp((string) ($b['start_date'] ?? ''), (string) ($a['start_date'] ?? ''));

                if ($byStart !== 0) {
                    return $byStart;
                }

                $end = fn (array $row): string => blank($row['end_date'] ?? null) ? '9999-12-31' : (string) $row['end_date'];

                return strcmp($end($b), $end($a));
            })
            ->values();
    }

    /** Rattache les profils existants (entreprises créées au besoin, écoles et clubs retrouvés). */
    public function backfill(): void
    {
        Profile::query()->whereNotNull('privacy_settings')->chunkById(200, function ($profiles): void {
            foreach ($profiles as $profile) {
                $settings = $profile->privacy_settings;

                if (! is_array($settings)) {
                    continue;
                }

                $linked = $this->link($settings, $profile->user_id);

                if ($linked !== $settings) {
                    $profile->privacy_settings = $linked;
                    $profile->saveQuietly();
                }
            }
        });
    }

    /** @return Collection<int, OrgNode> */
    private function clubs(): Collection
    {
        return $this->clubs ??= OrgNode::query()->where('kind', 'club')->with(['governorate:id,name', 'institution:id,name,logo_path'])->orderBy('id')
            ->get(['id', 'title', 'institution_name', 'institution_id', 'governorate_id', 'logo_path']);
    }
}
