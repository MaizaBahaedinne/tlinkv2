<?php

namespace Tests\Feature;

use App\Models\Badge;
use App\Models\Membership;
use App\Models\OrgNode;
use App\Models\Post;
use App\Models\Profile;
use App\Models\User;
use App\Models\UserBadge;
use App\Support\FrenchDate;
use App\Support\ProfileOrganizations;
use App\Support\SkillList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Page d'un membre : publications selon les droits du lecteur, onglets, parcours regroupé et dates en français. */
class MemberProfilePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-02 10:00:00');
    }

    private function club(string $title): OrgNode
    {
        return OrgNode::query()->create(['title' => $title, 'kind' => 'club', 'category' => 'university_club', 'scope' => 'university']);
    }

    /** @param array<string, mixed> $override */
    private function join(User $user, OrgNode $club, array $override = []): void
    {
        Membership::query()->create([...['user_id' => $user->id, 'scope' => 'university', 'node_id' => $club->id, 'status' => 'approved', 'membership_type' => 'member', 'starts_at' => '2026-09-01'], ...$override]);
    }

    private function publish(User $author, string $content, string $visibility = 'authenticated', ?OrgNode $club = null, int $daysAgo = 0): Post
    {
        return Post::query()->create(['user_id' => $author->id, 'type' => 'text', 'visibility' => $visibility, 'node_id' => $club?->id, 'content' => $content, 'comments_enabled' => true, 'published_at' => now()->subDays($daysAgo)]);
    }

    public function test_each_reader_only_gets_the_publications_they_may_read(): void
    {
        $club = $this->club('Club Tunivisions Carthage');
        [$author, $teammate, $stranger] = [User::factory()->create(), User::factory()->create(), User::factory()->create()];
        $this->join($author, $club);
        $this->join($teammate, $club);
        $this->publish($author, 'Pour la communauté');
        $this->publish($author, 'Pour le club', 'club', $club);
        $this->publish($author, 'Brouillon personnel', 'restricted');
        $this->publish($stranger, 'Une autre personne');

        $read = fn (User $reader): array => collect($this->actingAs($reader)->getJson(route('member.posts', $author))->assertOk()->json('posts'))->pluck('content')->sort()->values()->all();

        $this->assertSame(['Pour la communauté'], $read($stranger));
        $this->assertSame(['Pour la communauté', 'Pour le club'], $read($teammate));
        $this->assertSame(['Brouillon personnel', 'Pour la communauté', 'Pour le club'], $read($author));
    }

    public function test_older_publications_follow_without_duplicates(): void
    {
        [$author, $reader] = [User::factory()->create(), User::factory()->create()];
        $ids = collect(range(0, 4))->map(fn (int $day): int => $this->publish($author, 'Jour '.$day, daysAgo: $day)->id);

        $first = $this->actingAs($reader)->getJson(route('member.posts', $author))->assertOk()->assertJsonPath('has_more', true)->json('posts');
        $next = $this->getJson(route('member.posts', [$author, 'avant' => end($first)['id']]))->assertOk()->assertJsonPath('has_more', false)->json('posts');

        $this->assertSame($ids->all(), [...array_column($first, 'id'), ...array_column($next, 'id')]);
    }

    public function test_publications_need_an_active_member_and_a_signed_in_reader(): void
    {
        $gone = User::factory()->create(['is_active' => false]);

        $this->get(route('member.posts', $gone))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->getJson(route('member.posts', $gone))->assertNotFound();
    }

    public function test_tabs_match_the_sections_of_the_page(): void
    {
        [$member, $reader] = [User::factory()->create(), User::factory()->create()];

        $this->actingAs($reader)->get(route('member.show', $member))->assertOk()
            ->assertSee('href="#publications"', false)
            ->assertDontSee('href="#badges"', false)->assertDontSee('href="#parcours"', false)->assertDontSee('href="#experience"', false)->assertDontSee('Expérience associative')->assertDontSee('href="#recommandations"', false);

        Profile::query()->create(['user_id' => $member->id, 'bio' => 'Bonjour', 'privacy_settings' => ['professional_experiences' => [['company' => 'Agence', 'role' => 'Stagiaire']]]]);
        UserBadge::query()->create(['user_id' => $member->id, 'badge_id' => Badge::query()->create(['slug' => 'leader', 'name' => 'Leader', 'tier' => 'gold'])->id, 'awarded_at' => now()]);

        $page = $this->get(route('member.show', $member))->assertOk();
        foreach (['publications', 'experience', 'badges'] as $section) {
            $page->assertSee('href="#'.$section.'"', false)->assertSee('id="'.$section.'"', false);
        }
    }

    public function test_memberships_are_grouped_by_structure_with_one_validation_mention(): void
    {
        $member = User::factory()->create();
        $club = $this->club('Club Tunivisions Carthage');
        $this->join($member, $club);
        $this->join($member, $club, ['starts_at' => '2019-10-26']);
        $this->join($member, $this->club('Club Tunivisions Sousse'), ['starts_at' => '2024-09-01', 'ends_at' => '2025-08-31']);

        $html = $this->actingAs(User::factory()->create())->get(route('member.show', $member))->assertOk()
            ->assertSee('Depuis septembre 2026')
            ->assertSee('Mandat 2019-2020')
            ->assertSee('Septembre 2024 – août 2025')
            ->assertDontSee('2026-09-01')->getContent();

        $this->assertSame(1, substr_count($html, 'Adhésions validées par Tunivisions'));
        $this->assertSame(1, substr_count(substr($html, (int) strpos($html, 'id="parcours"')), '>Club Tunivisions Carthage</p>'));
    }

    public function test_following_mandates_with_the_same_role_share_one_line(): void
    {
        $member = User::factory()->create();
        $club = $this->club('Club Tunivisions Carthage');
        foreach ([2021, 2022, 2023, 2024, 2025, 2026] as $year) {
            $this->join($member, $club, ['starts_at' => $year.'-09-01', 'ends_at' => $year < 2026 ? ($year + 1).'-08-31' : null]);
        }
        $this->join($member, $club, ['starts_at' => '2018-09-01', 'ends_at' => '2019-08-31']);
        $this->join($member, $club, ['starts_at' => '2022-09-01', 'ends_at' => '2023-08-31', 'membership_type' => 'president']);

        $entries = (new ProfileOrganizations)->structures($member->id)->sole()['entries'];

        $this->assertEqualsCanonicalizing(
            [['Membre', '2021 à aujourd’hui', 6], ['Président(e)', 'septembre 2022 – août 2023', 1], ['Membre', 'septembre 2018 – août 2019', 1]],
            $entries->map(fn (array $entry): array => [$entry['role'], $entry['period'], count($entry['mandates'])])->all(),
        );
        $this->actingAs($member)->get('/profil')->assertOk()->assertSee('Voir les 6 mandats')->assertSee('aria-expanded="false"', false);
    }

    public function test_a_skill_keeps_the_commas_between_its_parentheses(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)->patch(route('profile.update'), ['section' => 'skill_keywords', 'keywords' => 'Laravel, Protection des données (RGPD, CCPA), , Design'])->assertSessionHasNoErrors();

        $this->assertSame(['Laravel', 'Protection des données (RGPD, CCPA)', 'Design'], $member->profile()->first()->privacy_settings['skill_keywords']);
    }

    /** @param list<string> $expected */
    #[DataProvider('cutSkills')]
    public function test_cut_skills_are_joined_again(string $text, array $expected): void
    {
        $this->assertSame($expected, SkillList::repair(array_map(trim(...), explode(',', $text))));
    }

    /** @return array<string, array{string, list<string>}> */
    public static function cutSkills(): array
    {
        return [
            'trois morceaux' => ['A (b, c, d), E', ['A (b, c, d)', 'E']],
            'parenthèses imbriquées' => ['A (b (c, d), e), F', ['A (b (c, d), e)', 'F']],
            'jamais refermée' => ['A (b, C, D', ['A (b', 'C', 'D']],
            'sans parenthèse' => ['A, B', ['A', 'B']],
        ];
    }

    public function test_the_repair_command_only_writes_when_asked(): void
    {
        $profile = Profile::query()->create(['user_id' => User::factory()->create()->id, 'privacy_settings' => ['skill_keywords' => ['PHP', 'Données (RGPD', 'CCPA)'], 'languages' => [['name' => 'Français']]]]);

        $this->artisan('profiles:repair-skills')->expectsOutputToContain('Données (RGPD, CCPA)')->assertSuccessful();
        $this->assertCount(3, $profile->fresh()->privacy_settings['skill_keywords']);

        $this->artisan('profiles:repair-skills', ['--apply' => true])->assertSuccessful();
        $this->assertSame(['skill_keywords' => ['PHP', 'Données (RGPD, CCPA)'], 'languages' => [['name' => 'Français']]], $profile->fresh()->privacy_settings);
        $this->artisan('profiles:repair-skills')->expectsOutputToContain('0 profil(s)')->assertSuccessful();
    }

    public function test_long_skill_lists_start_with_eight(): void
    {
        $member = User::factory()->create();
        Profile::query()->create(['user_id' => $member->id, 'privacy_settings' => ['skill_keywords' => array_map(fn (int $n): string => 'Compétence '.$n, range(1, 11))]]);

        $html = $this->actingAs(User::factory()->create())->get(route('member.show', $member))->assertOk()->assertSee('Voir tout (11)')->getContent();

        $this->assertSame(3, substr_count($html, 'data-part="skills" hidden'));
    }

    public function test_the_owner_edits_their_profile_instead_of_writing_to_themselves(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)->get('/profil')->assertOk()->assertSee('Partager')->assertSee("openProfileModal('modal-about')", false)->assertDontSee('Envoyer un message');
    }

    #[DataProvider('periods')]
    public function test_periods_read_in_french(?string $start, ?string $end, string $expected): void
    {
        $this->assertSame($expected, FrenchDate::period($start, $end));
    }

    /** @return array<string, array{?string, ?string, string}> */
    public static function periods(): array
    {
        return [
            'en cours' => ['2026-09-01', null, 'depuis septembre 2026'],
            'terminée' => ['2024-09-01', '2025-08-31', 'septembre 2024 – août 2025'],
            'même mois' => ['2024-09-01', '2024-09-20', 'septembre 2024'],
            'fin seule' => ['', '2025-08-31', 'jusqu’en août 2025'],
            'année seule' => ['2020', null, 'depuis 2020'],
            'sans date' => [null, '', ''],
        ];
    }
}
