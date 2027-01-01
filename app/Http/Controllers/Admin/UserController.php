<?php

namespace App\Http\Controllers\Admin;

use App\Models\Badge;
use App\Models\Governorate;
use App\Models\OrgNode;
use App\Models\Profile;
use App\Models\User;
use App\Models\UserBadge;
use App\Support\AccessLevels;
use App\Support\ClubTeams;
use App\Support\MemberJourney;
use App\Support\Plural;
use App\Support\SkillList;
use App\Support\SuspiciousName;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends AdminController
{
    private const ACTIVITIES = ['posted' => 'A publié', 'member' => 'A une adhésion', 'position' => 'Occupe un poste', 'none' => 'Aucune activité'];

    private const STATUSES = ['suspects' => 'Suspects (nom douteux)', 'suspended' => 'Suspendus'];

    public function index(Request $request): View
    {
        $levels = array_diff_key(AccessLevels::LEVELS, [AccessLevels::NONE => true]);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'access' => ['nullable', Rule::in(array_keys($levels))],
            'status' => ['nullable', Rule::in(array_keys(self::STATUSES))],
            'club' => ['nullable', 'integer'],
            'position' => ['nullable', 'string', 'max:120'],
            'activity' => ['nullable', Rule::in(array_keys(self::ACTIVITIES))],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);
        [$sort, $dir, $perPage] = $this->listing($request, ['name', 'memberships_count', 'posts_count', 'created_at']);

        $visible = $this->visibleUserScopes($request);
        $today = now()->toDateString();
        $current = fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', $today);

        $users = User::query()
            ->with([
                'profile:id,user_id,headline,photo_path',
                'orgPerson.assignments' => fn ($query) => $query->where($current)->with('node:id,title,access_level'),
            ])
            ->withCount(['posts', 'memberships'])
            ->when($visible !== null, fn ($query) => $this->restrictToScopes($query, $visible))
            ->when($filters['q'] ?? null, function ($query, $needle): void {
                $query->where(fn ($inner) => $inner->where('name', 'like', "%{$needle}%")->orWhere('first_name', 'like', "%{$needle}%")->orWhere('last_name', 'like', "%{$needle}%")->orWhere('email', 'like', "%{$needle}%"));
            })
            ->when($filters['access'] ?? null, function ($query, $level) use ($current): void {
                $query->whereHas('orgPerson.assignments', fn ($assignments) => $assignments->where($current)
                    ->whereHas('node', fn ($node) => $node->where('access_level', $level)));
            })
            ->when(($filters['status'] ?? null) === 'suspects', fn ($query) => $query->whereIn('id', SuspiciousName::userIds()))
            ->when(($filters['status'] ?? null) === 'suspended', fn ($query) => $query->where('is_active', false))
            ->when($filters['club'] ?? null, function ($query, $club) use ($current): void {
                $nodes = ClubTeams::nodeIds((int) $club);
                $query->where(fn ($inner) => $inner
                    ->whereHas('memberships', fn ($memberships) => $memberships->whereIn('node_id', $nodes))
                    ->orWhereHas('orgPerson.assignments', fn ($assignments) => $assignments->where($current)->whereIn('node_id', $nodes)));
            })
            ->when($filters['position'] ?? null, fn ($query, $title) => $query->whereHas('orgPerson.assignments', fn ($assignments) => $assignments->where($current)
                ->whereHas('node', fn ($node) => $node->where('title', 'like', '%'.addcslashes($title, '\\%_').'%'))))
            ->when($filters['activity'] ?? null, function ($query, $activity) use ($current): void {
                $holds = fn ($assignments) => $assignments->where($current);
                match ($activity) {
                    'posted' => $query->has('posts'),
                    'member' => $query->has('memberships'),
                    'position' => $query->whereHas('orgPerson.assignments', $holds),
                    default => $query->doesntHave('posts')->doesntHave('memberships')->whereDoesntHave('orgPerson.assignments', $holds),
                };
            })
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->where('created_at', '>=', Carbon::parse($date)->startOfDay()))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->where('created_at', '<=', Carbon::parse($date)->endOfDay()))
            ->when($sort, fn ($query, $column) => $query->orderBy($column, $dir))
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'filters' => $filters,
            'levels' => $levels,
            'statuses' => self::STATUSES,
            'activities' => self::ACTIVITIES,
            'clubs' => OrgNode::query()->where('kind', 'club')->orderBy('title')->pluck('title', 'id')->all(),
            'sort' => $sort,
            'dir' => $dir,
            'canEdit' => $this->context($request)->isGlobal('entity.manage'),
        ]);
    }

    /**
     * Actions groupées contre les faux comptes. Un compte qui a un poste ou une adhésion n'est jamais touché ici,
     * et la suppression ne concerne que des comptes déjà suspendus : une erreur de sélection reste rattrapable.
     */
    public function bulk(Request $request): RedirectResponse
    {
        $this->authorizeEdit($request);

        $data = $request->validate([
            'action' => ['required', Rule::in(['suspend', 'restore', 'delete'])],
            'users' => ['required', 'array', 'max:100'],
            'users.*' => ['integer'],
        ]);

        $users = User::query()
            ->whereIn('id', $data['users'])
            ->whereKeyNot($request->user()->id)
            ->where('is_active', $data['action'] === 'suspend')
            ->when($data['action'] !== 'restore', fn ($query) => $query->whereDoesntHave('memberships')->whereDoesntHave('orgPerson'))
            ->with('profile')
            ->get();
        $done = 0;

        foreach ($users as $user) {
            $done += match ($data['action']) {
                'suspend' => $this->suspend($request, $user),
                'restore' => $this->restore($request, $user),
                'delete' => $this->destroyAccount($request, $user),
            };
        }

        $skipped = count(array_unique($data['users'])) - $done;
        $verb = ['suspend' => 'suspendu(s)', 'restore' => 'réactivé(s)', 'delete' => 'supprimé(s)'][$data['action']];
        $why = $data['action'] === 'delete' ? 'seul un compte suspendu, sans poste ni adhésion, peut être supprimé' : 'compte avec un poste ou une adhésion, ou déjà dans cet état';

        return back()->with($done > 0 ? 'status' : 'error', Plural::fr($done, 'compte(s) '.$verb).'.'
            .($skipped > 0 ? ' '.Plural::fr($skipped, 'compte(s) ignoré(s)').' ('.$why.').' : ''));
    }

    private function suspend(Request $request, User $user): int
    {
        $user->forceFill(['is_active' => false, 'deactivated_at' => now(), 'deactivated_reason' => 'Compte suspect (action groupée)', 'remember_token' => null])->save();
        DB::table('sessions')->where('user_id', $user->id)->delete();
        $this->audit($request, 'admin.user.updated', $user, ['fields' => ['is_active'], 'bulk' => 'suspend']);

        return 1;
    }

    private function restore(Request $request, User $user): int
    {
        $user->forceFill(['is_active' => true, 'deactivated_at' => null, 'deactivated_reason' => null])->save();
        $this->audit($request, 'admin.user.updated', $user, ['fields' => ['is_active'], 'bulk' => 'restore']);

        return 1;
    }

    private function destroyAccount(Request $request, User $user): int
    {
        $photo = $user->profile?->photo_path;

        try {
            DB::transaction(function () use ($user): void {
                DB::table('sessions')->where('user_id', $user->id)->delete();
                $user->delete();
            });
        } catch (QueryException $exception) {
            // Le compte est lié à des données qui doivent rester (commande, paiement…) : il reste suspendu.
            report($exception);

            return 0;
        }

        $this->deleteAvatarFile($photo);
        $this->audit($request, 'admin.user.deleted', $user, ['name' => $user->name, 'email' => $user->email]);

        return 1;
    }

    public function show(Request $request, User $user): View
    {
        $visible = $this->visibleUserScopes($request);

        if ($visible !== null) {
            abort_unless($this->restrictToScopes(User::query()->whereKey($user->id), $visible)->exists(), 403, 'Cet utilisateur est hors de votre périmètre.');
        }

        $user->load('profile');
        $profile = $user->profile;
        $journey = new MemberJourney;

        $earned = UserBadge::query()->where('user_id', $user->id)->pluck('awarded_at', 'badge_id');
        $badges = Badge::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get()
            ->each(fn (Badge $badge) => $badge->setAttribute('awarded_at', $earned[$badge->id] ?? null))
            ->sortByDesc(fn (Badge $badge) => $badge->awarded_at !== null)
            ->values();

        $split = fn (?string $value, string $separator) => collect(preg_split($separator, (string) $value))->map(fn ($item) => trim((string) $item))->filter()->values();

        return view('admin.users.show', [
            'user' => $user,
            'profile' => $profile,
            'avatarUrl' => $profile?->photo_path ? Storage::disk('public')->url($profile->photo_path) : null,
            'coverUrl' => $profile?->cover_path ? Storage::disk('public')->url($profile->cover_path) : null,
            'governorate' => $profile?->governorate_id ? Governorate::query()->whereKey($profile->governorate_id)->value('name') : null,
            'skills' => collect(SkillList::split($profile?->skills)),
            'languages' => $split($profile?->languages, '/,/'),
            'canEdit' => $this->context($request)->isGlobal('entity.manage'),
            'canImpersonate' => ImpersonationController::canImpersonate($request, $user),
            'canLinkPeople' => $this->visibleUserScopes($request) === null,
            'currentMandate' => $journey->currentMandate(),
            'currentPositions' => $journey->currentPositions($user),
            'journey' => $journey->byMandate($user),
            'badges' => $badges,
            'badgesEarned' => $earned->count(),
            'postsCount' => $user->posts()->count(),
            'recentPosts' => $user->posts()->latest('id')->limit(5)->get(['id', 'content', 'type', 'created_at']),
        ]);
    }

    public function edit(Request $request, User $user): View
    {
        $this->authorizeEdit($request);

        $user->load('profile');

        return view('admin.users.edit', [
            'user' => $user,
            'profile' => $user->profile ?? new Profile,
            'isSelf' => $user->is($request->user()),
            'genders' => ['male' => 'Homme', 'female' => 'Femme'],
            'governorates' => Governorate::query()->orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorizeEdit($request);

        $isSelf = $user->is($request->user());

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', Password::defaults()],
            'is_active' => ['nullable', 'boolean'],
            'deactivated_reason' => ['nullable', 'string', 'max:1000'],
            'headline' => ['nullable', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:20'],
            'phone_secondary' => ['nullable', 'string', 'max:20'],
            'gender' => ['nullable', Rule::in(['male', 'female'])],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'address' => ['nullable', 'string', 'max:500'],
            'governorate_id' => ['nullable', 'integer', Rule::exists('governorates', 'id')],
            'delegation' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:4000'],
            'avatar' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_avatar' => ['nullable', 'boolean'],
        ]);

        $user->first_name = trim($data['first_name']);
        $user->last_name = trim($data['last_name']);
        $user->email = $data['email'];

        $changed = ['first_name', 'last_name', 'email'];

        if (! empty($data['password'])) {
            $user->password = $data['password'];
            $changed[] = 'password';
        }

        // On ne peut pas desactiver son propre compte.
        $active = $isSelf ? true : (bool) ($data['is_active'] ?? $user->is_active);

        if ($active !== (bool) $user->is_active) {
            $changed[] = 'is_active';
        }

        $user->is_active = $active;
        $user->deactivated_at = $active ? null : ($user->deactivated_at ?? now());
        $user->deactivated_reason = $active ? null : ($data['deactivated_reason'] ?? null);
        $user->save();

        $profile = $user->profile()->firstOrNew([]);
        $profile->fill(array_intersect_key($data, array_flip([
            'headline', 'phone', 'phone_secondary', 'gender', 'birth_date', 'address', 'governorate_id', 'delegation', 'bio',
        ])));
        $profile->user_id = $user->id;

        if ($request->hasFile('avatar')) {
            $this->deleteAvatarFile($profile->photo_path);
            $profile->photo_path = $request->file('avatar')->store('profiles/avatars', 'public');
            $changed[] = 'avatar';
        } elseif ($request->boolean('remove_avatar') && $profile->photo_path) {
            $this->deleteAvatarFile($profile->photo_path);
            $profile->photo_path = null;
            $changed[] = 'avatar';
        }

        $profile->save();

        $this->audit($request, 'admin.user.updated', $user, ['fields' => $changed]);

        return redirect()->route('admin.users.show', $user)->with('status', 'Utilisateur mis à jour.');
    }

    /**
     * Modifier un compte (e-mail, mot de passe, activation) est reserve aux administrateurs globaux.
     */
    private function authorizeEdit(Request $request): void
    {
        abort_unless($this->context($request)->isGlobal('entity.manage'), 403, 'Seuls les administrateurs globaux peuvent modifier un utilisateur.');
    }

    /**
     * Supprime l'ancienne photo, uniquement si elle a ete stockee par l'application.
     */
    private function deleteAvatarFile(?string $path): void
    {
        if ($path && str_starts_with($path, 'profiles/avatars/')) {
            Storage::disk('public')->delete($path);
        }
    }
}
