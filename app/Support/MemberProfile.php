<?php

namespace App\Support;

use App\Models\Membership;
use App\Models\OrgAssignment;
use App\Models\OrgNode;
use App\Models\Post;
use App\Models\Profile;
use App\Models\User;
use App\Models\UserBadge;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Données communes à la page d'un membre et à son propre profil : en-tête, publications, parcours, badges. */
final class MemberProfile
{
    private const POSTS_SHOWN = 3;

    private const POSTS_MORE = 6;

    /** @return array<string, mixed> */
    public static function for(User $member, Profile $profile, User $viewer): array
    {
        $organizations = new ProfileOrganizations;
        $sections = $organizations->sections($profile);
        $posts = self::posts($member, $viewer);
        $positions = self::currentPositions($member);
        $role = $positions->first()?->title ?: ($profile->headline ?: null);

        return [
            'profile' => $profile,
            'avatarUrl' => self::fileUrl($profile->photo_path),
            'coverUrl' => self::fileUrl($profile->cover_path),
            'avatarInitials' => Str::upper(Str::substr(
                collect(explode(' ', $member->name))->filter()->map(fn (string $part): string => Str::substr($part, 0, 1))->join(''),
                0,
                2,
            )),
            ...$sections,
            'structures' => $organizations->structures($member->id),
            'otherMemberships' => $member->is($viewer) ? $organizations->otherMemberships($member->id) : collect(),
            'participations' => Participations::for($member, $profile, $member->is($viewer)),
            'participationsHidden' => Participations::hidden($profile),
            'role' => $role,
            'clubs' => self::clubs($member, $positions),
            'school' => $sections['highlights']->firstWhere('kind', 'school'),
            'earnedBadges' => UserBadge::earnedBy($member->id),
            'postsPayload' => [
                'initialPosts' => $posts['posts'],
                'hasMore' => $posts['has_more'],
                'moreUrl' => route('member.posts', $member, false),
                'csrf' => csrf_token(),
                'own' => $member->is($viewer),
                'firstName' => $member->first_name ?: $member->name,
            ],
        ];
    }

    /**
     * Publications du membre que la personne connectée a le droit de lire, comme dans le fil ; à partir de la dernière déjà affichée.
     *
     * @return array{posts: Collection<int, array<string, mixed>>, has_more: bool}
     */
    public static function posts(User $member, User $viewer, ?int $before = null): array
    {
        $limit = $before === null ? self::POSTS_SHOWN : self::POSTS_MORE;
        $last = $before === null ? null : Post::query()->where('user_id', $member->id)->find($before);

        $posts = FeedPostPresenter::load()
            ->where('posts.user_id', $member->id)
            ->visibleTo($viewer)
            ->when($last !== null, fn ($query) => $query->where(fn ($older) => $older
                ->where('published_at', '<', $last->published_at)
                ->orWhere(fn ($same) => $same->where('published_at', $last->published_at)->where('id', '<', $last->id))))
            ->latest('published_at')->latest('id')->limit($limit + 1)->get();

        return [
            'posts' => FeedPostPresenter::collection($posts->take($limit), $viewer->id),
            'has_more' => $posts->count() > $limit,
        ];
    }

    private static function fileUrl(?string $path): ?string
    {
        return $path && Storage::disk('public')->exists($path) ? Storage::disk('public')->url($path) : null;
    }

    /** @return Collection<int, OrgNode> postes occupés en ce moment, le plus récent d'abord */
    private static function currentPositions(User $member): Collection
    {
        return OrgAssignment::query()
            ->whereHas('person', fn ($query) => $query->where('user_id', $member->id))
            ->whereHas('node', fn ($query) => $query->where('kind', 'position'))
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', now()->toDateString()))
            ->with('node')->latest('starts_at')->latest('id')->get()
            ->map(fn (OrgAssignment $assignment): OrgNode => $assignment->node)->values();
    }

    /**
     * Clubs affichés sous le poste : ceux des postes occupés et des adhésions du mandat en cours, à défaut celui de la dernière adhésion validée.
     *
     * @param  Collection<int, OrgNode>  $positions
     * @return Collection<int, OrgNode>
     */
    private static function clubs(User $member, Collection $positions): Collection
    {
        $memberships = Membership::query()
            ->where('user_id', $member->id)->where('status', 'approved')->whereNotNull('node_id')
            ->with('node')->orderByRaw('coalesce(starts_at, created_at) desc')->latest('id')->get();
        // Une adhésion sans date de fin ne vaut que pour le mandat de son début.
        [$current, $past] = $memberships->partition(fn (Membership $membership): bool => $membership->ends_at !== null
            ? ! $membership->ends_at->endOfDay()->isPast()
            : FrenchDate::academicYear($membership->starts_at ?? $membership->created_at) >= FrenchDate::academicYear(now()));
        $clubsOf = fn (Collection $nodes): Collection => $nodes->map(fn (?OrgNode $node): ?OrgNode => self::clubOf($node))->filter()->unique('id')->values();

        $clubs = $clubsOf($positions->toBase()->concat($current->pluck('node')));

        return $clubs->isNotEmpty() ? $clubs : $clubsOf($past->pluck('node'))->take(1);
    }

    /** Club auquel appartient un bloc : lui-même s'il en est un, sinon son plus proche parent qui en est un. */
    private static function clubOf(?OrgNode $node): ?OrgNode
    {
        for ($guard = 0; $guard < 20 && $node !== null; $guard++) {
            if ($node->kind === 'club') {
                return $node;
            }

            $node = $node->parent_id !== null ? OrgNode::query()->find($node->parent_id) : null;
        }

        return null;
    }
}
