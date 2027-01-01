<?php

namespace App\Http\Controllers\Admin;

use App\Models\AuditLog;
use App\Models\FoundationEvent;
use App\Models\Membership;
use App\Models\ModerationReport;
use App\Models\OrgNode;
use App\Models\Post;
use App\Models\User;
use App\Support\AdminTodo;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends AdminController
{
    private const CHART_DAYS = 14;

    public function __invoke(Request $request): View
    {
        $ctx = $this->context($request);
        $user = $request->user();

        $canPlatform = $ctx->allowsModule(['entity.manage'], 'organization.chart');
        $canUsers = $ctx->allowsModule(['entity.manage'], 'members.users');
        $canClubs = $ctx->allowsModule(['entity.manage'], 'organization.clubs');
        $canAudit = $ctx->allowsModule(['entity.manage'], 'governance.audit');
        $canMemberships = $ctx->allowsModule(['membership.manage'], 'members.memberships');
        $canModeration = $ctx->allowsModule(['post.moderate'], 'governance.moderation');
        $canEvents = $ctx->allowsModule(['event.manage'], 'events.events');

        $stats = [];

        if ($canUsers) {
            $stats[] = [
                'label' => 'Utilisateurs',
                'value' => User::query()->count(),
                'icon' => 'user',
                'tone' => 'blue',
                'hint' => '+'.User::query()->where('created_at', '>=', now()->subDays(30))->count().' sur 30 jours',
                'href' => route('admin.users.index'),
            ];
        }

        if ($canClubs) {
            $stats[] = [
                'label' => 'Clubs',
                'value' => $this->scoped(OrgNode::query()->where('kind', 'club'), $request, 'entity.manage')->count(),
                'icon' => 'users',
                'tone' => 'cyan',
                'hint' => 'Actifs : '.$this->scoped(OrgNode::query()->where('kind', 'club'), $request, 'entity.manage')->where('status', 'active')->count(),
                'href' => route('admin.clubs.index'),
            ];
        }

        if ($canEvents) {
            $stats[] = [
                'label' => 'Événements à venir',
                'value' => $this->scoped(FoundationEvent::query(), $request, 'event.manage')
                    ->where('status', 'published')
                    ->where('starts_at', '>=', now())
                    ->count(),
                'icon' => 'calendar',
                'tone' => 'green',
                'hint' => 'Publiés',
                'href' => route('admin.events.index'),
            ];
        }

        return view('admin.dashboard', [
            'stats' => $stats,
            'todo' => AdminTodo::items($ctx),
            'launch' => AdminTodo::launch($ctx),
            'chart' => $canPlatform ? $this->activityChart() : null,
            'pendingMemberships' => $canMemberships
                ? $this->scoped(Membership::query(), $request, 'membership.manage')
                    ->with(['user:id,name,email'])
                    ->where('status', 'pending')
                    ->latest('id')
                    ->limit(5)
                    ->get()
                : null,
            'pendingReports' => $canModeration
                ? ModerationReport::query()->where('status', 'pending')->latest('id')->limit(5)->get()
                : null,
            'organization' => $canPlatform
                ? $this->organization($request)
                : null,
            'recentAudit' => $canAudit
                ? $this->recentAudit()
                : null,
            'today' => Carbon::now()->locale('fr')->translatedFormat('l j F Y'),
            'firstName' => explode(' ', trim($user->name))[0] ?? $user->name,
            'ctx' => $ctx,
        ]);
    }

    /**
     * Perimetres geres avec leurs effectifs : clubs de l'organigramme et adhesions.
     *
     * @return array<int, array{slug: string, name: string, clubs: int, memberships: int}>
     */
    private function organization(Request $request): array
    {
        $options = $this->scopeOptions($request, 'entity.manage');
        $clubs = OrgNode::query()->where('kind', 'club')->whereIn('scope', array_keys($options))->groupBy('scope')->selectRaw('scope, count(*) as total')->pluck('total', 'scope');
        $members = Membership::query()->whereIn('scope', array_keys($options))->groupBy('scope')->selectRaw('scope, count(*) as total')->pluck('total', 'scope');

        return collect($options)->map(fn (string $name, string $slug): array => [
            'slug' => $slug,
            'name' => $name,
            'clubs' => (int) ($clubs[$slug] ?? 0),
            'memberships' => (int) ($members[$slug] ?? 0),
        ])->values()->all();
    }

    /**
     * Dernières actions : une même action répétée de suite par la même personne ne prend qu'une ligne (« 4 fois »).
     *
     * @return Collection<int, AuditLog>
     */
    private function recentAudit(): Collection
    {
        $lines = collect();

        foreach (AuditLog::query()->with('actor:id,name')->latest('id')->limit(60)->get() as $log) {
            $last = $lines->last();

            if ($last && $last->action === $log->action && $last->actor_id === $log->actor_id) {
                $last->times++;

                continue;
            }

            $log->times = 1;
            $lines->push($log);
        }

        return $lines->take(7);
    }

    /**
     * @return array{days: array<int, array{label: string, users: int, posts: int, users_pct: int, posts_pct: int}>, total_users: int, total_posts: int, ticks: array<int, int>}
     */
    private function activityChart(): array
    {
        $from = now()->subDays(self::CHART_DAYS - 1)->startOfDay();

        $users = User::query()
            ->where('created_at', '>=', $from)
            ->get(['created_at'])
            ->groupBy(fn ($row) => $row->created_at->format('Y-m-d'))
            ->map->count();

        $posts = Post::query()
            ->where('created_at', '>=', $from)
            ->get(['created_at'])
            ->groupBy(fn ($row) => $row->created_at->format('Y-m-d'))
            ->map->count();

        $max = 1;
        $days = [];

        for ($i = 0; $i < self::CHART_DAYS; $i++) {
            $date = $from->copy()->addDays($i);
            $key = $date->format('Y-m-d');
            $userCount = (int) ($users[$key] ?? 0);
            $postCount = (int) ($posts[$key] ?? 0);
            $max = max($max, $userCount, $postCount);

            $days[] = [
                'label' => $date->format('d/m'),
                'users' => $userCount,
                'posts' => $postCount,
            ];
        }

        // Échelle ronde et paire, pour que la graduation du milieu soit un nombre entier.
        $unit = 10 ** (int) floor(log10($max));
        $max = (int) collect([2, 4, 6, 10, 20])->map(fn (int $step): int => $step * $unit)->first(fn (int $step): bool => $step >= $max);

        foreach ($days as &$day) {
            $day['users_pct'] = (int) round(($day['users'] / $max) * 100);
            $day['posts_pct'] = (int) round(($day['posts'] / $max) * 100);
        }
        unset($day);

        return [
            'days' => $days,
            'ticks' => [$max, intdiv($max, 2), 0],
            'total_users' => array_sum(array_column($days, 'users')),
            'total_posts' => array_sum(array_column($days, 'posts')),
        ];
    }
}
