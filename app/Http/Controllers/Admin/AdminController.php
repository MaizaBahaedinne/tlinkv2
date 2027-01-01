<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminContext;
use App\Support\AuditLogger;
use App\Support\OrgScopes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

abstract class AdminController extends Controller
{
    protected const PAGE_SIZES = [25, 50, 100];

    protected function context(Request $request): AdminContext
    {
        return AdminContext::of($request);
    }

    /**
     * Restreint une requete aux perimetres que l'utilisateur peut gerer pour cette permission.
     */
    protected function scoped(Builder $query, Request $request, string $permission, string $column = 'scope'): Builder
    {
        $scope = $this->context($request)->scope($permission);

        abort_if($scope === null, 403, 'Acces refuse.');

        return $scope === [] ? $query : $query->whereIn($column, $scope);
    }

    protected function authorizeScope(Request $request, string $permission, ?string $scope): void
    {
        abort_unless(
            $this->context($request)->canManageScope($permission, $scope),
            403,
            'Cet element est hors de votre perimetre.'
        );
    }

    /**
     * Perimetres selectionnables dans les formulaires selon les droits.
     *
     * @return array<string, string> slug => nom
     */
    protected function scopeOptions(Request $request, string $permission): array
    {
        $scope = $this->context($request)->scope($permission);

        abort_if($scope === null, 403, 'Acces refuse.');

        return $scope === [] ? OrgScopes::all() : array_intersect_key(OrgScopes::all(), array_flip($scope));
    }

    /**
     * Action CRUD précise sur un module : le garde-fou des routes POST, que l'intergiciel accepte dès « créer » ou « modifier ».
     */
    protected function requireModuleAction(Request $request, string $module, string $action, string $permission = 'event.manage'): void
    {
        abort_unless(
            $this->context($request)->allowsModule([$permission], $module, [$action]),
            403,
            'Les habilitations de votre poste ne couvrent pas cette action.'
        );
    }

    /**
     * Tri et nombre de lignes demandés par l'adresse, limités aux valeurs permises.
     *
     * @param  array<int, string>  $columns
     * @return array{0: ?string, 1: string, 2: int} colonne (null = ordre par défaut), sens, lignes par page
     */
    protected function listing(Request $request, array $columns): array
    {
        $sort = $request->query('sort');
        $perPage = (int) $request->query('per_page');

        return [
            in_array($sort, $columns, true) ? $sort : null,
            $request->query('dir') === 'desc' ? 'desc' : 'asc',
            in_array($perPage, self::PAGE_SIZES, true) ? $perPage : self::PAGE_SIZES[0],
        ];
    }

    /**
     * Perimetres visibles pour la gestion des utilisateurs. null = aucune restriction (perimetre global).
     *
     * @return array<int, string>|null
     */
    protected function visibleUserScopes(Request $request): ?array
    {
        $context = $this->context($request);
        $ids = [];
        $hasAny = false;

        foreach (['entity.manage', 'membership.manage'] as $permission) {
            $scope = $context->scope($permission);

            if ($scope === null) {
                continue;
            }

            if ($scope === []) {
                return null;
            }

            $hasAny = true;
            $ids = array_merge($ids, $scope);
        }

        abort_unless($hasAny, 403, 'Acces refuse.');

        return array_values(array_unique($ids));
    }

    /**
     * @param  Builder<User>  $query
     * @param  array<int, string>  $scopes
     * @return Builder<User>
     */
    protected function restrictToScopes($query, array $scopes)
    {
        return $query->whereHas('memberships', fn ($memberships) => $memberships->whereIn('scope', $scopes));
    }

    protected function audit(Request $request, string $action, object $target, array $metadata = []): void
    {
        AuditLogger::record(
            actorId: $request->user()->id,
            action: $action,
            targetType: $target::class,
            targetId: $target->getKey(),
            metadata: $metadata,
            ip: $request->ip(),
        );
    }
}
