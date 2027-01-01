<?php

namespace Tests\Feature;

use App\Models\Membership;
use App\Models\OrgNode;
use App\Models\Post;
use App\Models\PostAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\GrantsAccess;
use Tests\TestCase;

/** Chaque publication n'est lisible, avec ses photos et vidéos, que par le public choisi par son auteur. */
class PostAudienceTest extends TestCase
{
    use GrantsAccess;
    use RefreshDatabase;

    private function makePost(User $author, string $visibility): Post
    {
        return Post::query()->create([
            'user_id' => $author->id, 'type' => 'text', 'visibility' => $visibility, 'sentiment' => 'neutral',
            'content' => "Publication {$visibility}", 'published_at' => now(),
        ]);
    }

    private function makeNode(string $kind, ?OrgNode $parent = null): OrgNode
    {
        return OrgNode::query()->create([
            'relation_type' => 'hierarchy', 'kind' => $kind, 'capacity' => 'multiple', 'access_level' => 'none',
            'category' => 'direction', 'title' => "Bloc {$kind}", 'scope' => $parent === null ? 'university' : null,
            'parent_id' => $parent?->id, 'sort_order' => 0,
        ]);
    }

    private function join(User $user, string $scope, ?OrgNode $club = null, ?string $endsAt = null, string $status = 'approved'): void
    {
        Membership::query()->create([
            'user_id' => $user->id, 'scope' => $scope, 'node_id' => $club?->id, 'status' => $status,
            'membership_type' => 'member', 'starts_at' => now()->subYear()->toDateString(), 'ends_at' => $endsAt,
        ]);
    }

    /** @return array<int, string> */
    private function feedOf(User $user): array
    {
        return array_column($this->actingAs($user)->getJson('/feed/posts')->assertOk()->json('posts'), 'visibility');
    }

    public function test_the_public_api_only_lists_public_posts(): void
    {
        $author = User::factory()->create();

        foreach (['public', 'authenticated', 'entity', 'department', 'club', 'restricted'] as $visibility) {
            $this->makePost($author, $visibility);
        }

        $this->getJson('/api/v1/posts')->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.visibility', 'public');
    }

    public function test_a_member_without_link_to_the_author_only_sees_community_posts(): void
    {
        $author = User::factory()->create();
        $this->join($author, 'university', $this->makeNode('club'));
        $member = User::factory()->create();

        foreach (['public', 'authenticated', 'entity', 'department', 'club', 'restricted'] as $visibility) {
            $this->makePost($author, $visibility);
        }

        $this->assertEqualsCanonicalizing(['public', 'authenticated'], $this->feedOf($member));
        $this->actingAs($member)->get('/feed')->assertOk()->assertSee('Publication authenticated')->assertDontSee('Publication restricted');
        $this->assertCount(6, $this->feedOf($author));
    }

    public function test_scope_and_club_posts_reach_the_members_of_the_same_scope_and_club(): void
    {
        $club = $this->makeNode('club');
        $author = User::factory()->create();
        $clubmate = User::factory()->create();
        $sameScope = User::factory()->create();
        $former = User::factory()->create();
        $pending = User::factory()->create();
        $this->join($author, 'university', $club);
        $this->join($clubmate, 'university', $club);
        $this->join($sameScope, 'university', $this->makeNode('club'));
        $this->join($former, 'university', $club, now()->subDay()->toDateString());
        $this->join($pending, 'university', $club, null, 'pending');
        $this->makePost($author, 'entity');
        $this->makePost($author, 'club');

        $this->assertEqualsCanonicalizing(['entity', 'club'], $this->feedOf($clubmate));
        $this->assertSame(['entity'], $this->feedOf($sameScope));
        $this->assertSame([], $this->feedOf($former));
        $this->assertSame([], $this->feedOf($pending));
    }

    public function test_a_post_attached_to_a_scope_follows_it_rather_than_the_memberships_of_its_author(): void
    {
        $author = User::factory()->create();
        $this->join($author, 'university');
        $member = User::factory()->create();
        $this->join($member, 'university');
        $this->makePost($author, 'entity')->update(['scope' => 'high-school']);

        $this->assertSame([], $this->feedOf($member));
    }

    public function test_department_posts_reach_the_holders_of_a_position_in_the_same_department(): void
    {
        $department = $this->makeNode('department');
        $lead = $this->makeNode('position', $department);
        $author = User::factory()->create();
        $colleague = User::factory()->create();
        $outsider = User::factory()->create();
        $this->placeOn($lead, $author);
        $this->placeOn($this->makeNode('position', $lead), $colleague);
        $this->placeOn($this->makeNode('position', $this->makeNode('department')), $outsider);
        $this->makePost($author, 'department');

        $this->assertSame(['department'], $this->feedOf($colleague));
        $this->assertSame([], $this->feedOf($outsider));
    }

    public function test_only_global_moderation_reads_restricted_posts(): void
    {
        $this->makePost(User::factory()->create(), 'restricted');
        $admin = User::factory()->create();
        $this->grantAccess($admin, 'global_admin');
        $manager = User::factory()->create();
        $this->grantAccess($manager, 'manager', 'university');

        $this->assertSame(['restricted'], $this->feedOf($admin));
        $this->assertSame([], $this->feedOf($manager));
    }

    #[TestWith(['/posts/%d/react', ['reaction_type' => 'like']])]
    #[TestWith(['/posts/%d/comment', ['content' => 'Bonjour']])]
    #[TestWith(['/posts/%d/share', ['channel' => 'internal']])]
    #[TestWith(['/posts/%d/view', []])]
    #[TestWith(['/api/v1/posts/%d/react', ['reaction_type' => 'like']])]
    #[TestWith(['/api/v1/posts/%d/comment', ['content' => 'Bonjour']])]
    #[TestWith(['/api/v1/posts/%d/share', ['channel' => 'internal']])]
    #[TestWith(['/api/v1/posts/%d/view', []])]
    public function test_acting_on_a_post_outside_ones_audience_is_not_found(string $path, array $data): void
    {
        $post = $this->makePost(User::factory()->create(), 'restricted');

        $this->actingAs(User::factory()->create())->postJson(sprintf($path, $post->id), $data)->assertNotFound();

        foreach (['post_reactions', 'comments', 'post_shares', 'post_views'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
    }

    public function test_photos_follow_the_audience_of_their_post(): void
    {
        Storage::fake('public');
        $author = User::factory()->create();
        $urls = [];

        foreach (['public', 'authenticated', 'restricted'] as $visibility) {
            Storage::disk('public')->put("posts/images/{$visibility}.jpg", 'image');
            $attachment = PostAttachment::query()->create([
                'post_id' => $this->makePost($author, $visibility)->id, 'disk' => 'public', 'path' => "posts/images/{$visibility}.jpg",
                'mime_type' => 'image/jpeg', 'size_bytes' => 5,
            ]);
            $urls[$visibility] = route('posts.attachments.show', $attachment);
        }

        $this->assertStringContainsString('public', (string) $this->get($urls['public'])->assertOk()->headers->get('Cache-Control'));
        $this->get($urls['authenticated'])->assertNotFound();
        $this->get($urls['restricted'])->assertNotFound();

        $this->actingAs(User::factory()->create());
        $this->assertStringContainsString('no-store', (string) $this->get($urls['authenticated'])->assertOk()->headers->get('Cache-Control'));
        $this->get($urls['restricted'])->assertNotFound();

        $this->actingAs($author)->get($urls['restricted'])->assertOk();
    }
}
