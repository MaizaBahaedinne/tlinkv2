<?php

namespace App\Http\Controllers\Admin;

use App\Models\OrgNode;
use App\Models\User;
use App\Support\OrgAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Recherche globale de l'administration (Ctrl+K) : membres et clubs, dans le périmètre du compte. Les pages sont filtrées dans le navigateur. */
class SearchController extends AdminController
{
    private const LIMIT = 6;

    public function __invoke(Request $request): JsonResponse
    {
        $term = trim((string) ($request->validate(['q' => ['required', 'string', 'min:2', 'max:100']])['q']));
        $like = '%'.addcslashes($term, '\\%_').'%';
        $context = $this->context($request);
        $results = [];

        if ($context->allowsModule(['entity.manage', 'membership.manage'], 'members.users')) {
            $visible = $this->visibleUserScopes($request);

            $results[] = ['title' => 'Membres', 'items' => User::query()
                ->when($visible !== null, fn ($query) => $this->restrictToScopes($query, $visible))
                ->where(fn ($query) => $query->where('name', 'like', $like)->orWhere('email', 'like', $like))
                ->orderBy('name')->limit(self::LIMIT)->get(['id', 'name', 'email'])
                ->map(fn (User $user): array => ['label' => $user->name, 'detail' => $user->email, 'url' => route('admin.users.show', $user)])->all()];
        }

        if ($context->allowsModule(['entity.manage'], 'organization.clubs')) {
            $reach = OrgAccess::manageableClubIds($request->user(), 'entity.manage');

            $results[] = ['title' => 'Clubs', 'items' => OrgNode::query()->where('kind', 'club')
                ->when($reach !== null, fn ($query) => $query->whereIn('id', $reach))
                ->where(fn ($query) => $query->where('title', 'like', $like)->orWhere('institution_name', 'like', $like))
                ->orderBy('title')->limit(self::LIMIT)->get(['id', 'title', 'category'])
                ->map(fn (OrgNode $club): array => ['label' => $club->title, 'detail' => OrgNode::CATEGORIES[$club->category] ?? 'Club', 'url' => route('admin.clubs.show', $club)])->all()];
        }

        return response()->json(['groups' => array_values(array_filter($results, fn (array $group): bool => $group['items'] !== []))]);
    }
}
