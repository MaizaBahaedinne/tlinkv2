<?php

namespace App\Http\Controllers\Admin;

use App\Models\EventRegistrationImport;
use App\Models\FoundationEvent;
use App\Models\Governorate;
use App\Models\User;
use App\Support\Events\RegistrationImportParser;
use App\Support\MembershipResponsibility;
use App\Support\OrgAccess;
use App\Support\OrgScopes;
use App\Support\Plural;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EventController extends AdminController
{
    public const STATUSES = [
        'draft' => 'Brouillon',
        'published' => 'Publié',
        'cancelled' => 'Annulé',
        'completed' => 'Terminé',
    ];

    public const REGISTRATION_STATUSES = [
        'pending' => 'En attente',
        'confirmed' => 'Confirmée',
        'waitlisted' => 'Liste d’attente',
        'rejected' => 'Refusée',
        'cancelled' => 'Annulée',
        'attended' => 'Présent',
        'absent' => 'Absent',
    ];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(self::STATUSES))],
            'scope' => ['nullable', Rule::in(OrgScopes::slugs())],
        ]);

        $events = $this->reach($this->scoped(FoundationEvent::query(), $request, 'event.manage'), $request)
            ->withCount('registrations')
            ->when($filters['q'] ?? null, fn ($query, $needle) => $query->where(fn ($inner) => $inner->where('title', 'like', "%{$needle}%")->orWhere('location', 'like', "%{$needle}%")))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['scope'] ?? null, fn ($query, $scope) => $query->where('scope', $scope))
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.events.index', [
            'events' => $events,
            'filters' => $filters,
            'statuses' => self::STATUSES,
            'scopes' => $this->scopeOptions($request, 'event.manage'),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.events.form', $this->formData($request, new FoundationEvent(['status' => 'draft'])));
    }

    public function store(Request $request): RedirectResponse
    {
        $responsibility = OrgAccess::responsibility($request->user(), 'event.manage');
        $nodeId = ! $responsibility['all'] && $responsibility['scopes'] === [] && count($responsibility['clubs']) === 1 ? $responsibility['clubs'][0] : null;

        $event = FoundationEvent::query()->create($this->validated($request) + ['organizer_id' => $request->user()->id, 'node_id' => $nodeId]);
        $this->syncCover($request, $event);

        $this->audit($request, 'admin.event.created', $event, ['title' => $event->title, 'scope' => $event->scope]);

        return redirect()->route('admin.events.show', $event)->with('status', "Événement « {$event->title} » créé.");
    }

    public function show(Request $request, FoundationEvent $event): View
    {
        $this->authorizeEvent($request, $event);

        $registrations = $event->registrations()->with(['user:id,name,email', 'release:id,name'])->latest('id')->get();

        return view('admin.events.show', [
            'event' => $event,
            'scopeName' => OrgScopes::label($event->scope),
            'organizerName' => $event->organizer_id ? User::query()->whereKey($event->organizer_id)->value('name') : null,
            'registrations' => $registrations,
            'statuses' => self::STATUSES,
            'registrationStatuses' => self::REGISTRATION_STATUSES,
            'registrationCounts' => $registrations->countBy('status'),
            'imports' => $event->registrationImports()->with('release:id,name')->orderBy('status')->orderBy('last_name')->orderBy('first_name')->get(),
            'releases' => $event->releases()->get(['id', 'name', 'price']),
        ]);
    }

    /**
     * Importe une liste (nom, prénom, téléphone) d'inscrits à une release : chacun complète ensuite sa fiche
     * depuis la page publique, avec son numéro de téléphone.
     */
    public function importRegistrations(Request $request, FoundationEvent $event): RedirectResponse
    {
        $this->authorizeEvent($request, $event);

        $data = $request->validate([
            'list' => ['required', 'string', 'max:100000'],
            'release_id' => ['nullable', Rule::exists('event_releases', 'id')->where('event_id', $event->id)],
        ], [
            'list.required' => 'Collez la liste des inscrits (nom, prénom, téléphone).',
            'release_id.exists' => 'Cette release n’appartient pas à l’événement.',
        ]);

        $parsed = RegistrationImportParser::parse($data['list']);

        if ($parsed['rows'] === []) {
            return back()->withInput()->withErrors(['list' => 'Aucune ligne exploitable : chaque ligne doit contenir un nom, un prénom et un numéro de téléphone.']);
        }

        $known = $event->registrationImports()->pluck('phone_key')->flip();
        $added = 0;
        $already = 0;

        foreach ($parsed['rows'] as $row) {
            if ($known->has($row['phone_key'])) {
                $already++;

                continue;
            }

            $event->registrationImports()->create($row + ['release_id' => $data['release_id'] ?? null]);
            $added++;
        }

        $this->audit($request, 'admin.event.registrations_imported', $event, ['added' => $added, 'already' => $already, 'invalid' => count($parsed['invalid'])]);

        $summary = Plural::fr($added, 'inscrit(s) importé(s)');
        $already += $parsed['duplicates'];

        if ($already > 0) {
            $summary .= ', '.$already.' déjà '.Plural::words($already, 'présent(s)').' (même numéro) '.Plural::words($already, 'ignoré(s)');
        }

        $response = back()->with('status', $summary.'.');

        return $parsed['invalid'] === []
            ? $response
            : $response->with('import_invalid', array_slice($parsed['invalid'], 0, 10));
    }

    public function destroyImport(Request $request, FoundationEvent $event, EventRegistrationImport $entry): RedirectResponse
    {
        $this->authorizeEvent($request, $event);
        abort_unless($entry->event_id === $event->id, 404);

        if ($entry->isCompleted()) {
            return back()->with('error', 'Cette fiche est déjà complétée : l’inscription existe, elle ne se supprime plus ici.');
        }

        $name = $entry->fullName();
        $entry->delete();
        $this->audit($request, 'admin.event.registration_import_removed', $event, ['name' => $name]);

        return back()->with('status', $name.' retiré(e) de la liste.');
    }

    public function edit(Request $request, FoundationEvent $event): View
    {
        $this->authorizeEvent($request, $event);

        return view('admin.events.form', $this->formData($request, $event));
    }

    public function update(Request $request, FoundationEvent $event): RedirectResponse
    {
        $this->authorizeEvent($request, $event);

        $event->update($this->validated($request));
        $this->syncCover($request, $event);

        $this->audit($request, 'admin.event.updated', $event, ['title' => $event->title, 'status' => $event->status]);

        return redirect()->route('admin.events.show', $event)->with('status', 'Événement mis à jour.');
    }

    public function destroy(Request $request, FoundationEvent $event): RedirectResponse
    {
        $this->authorizeEvent($request, $event);

        if ($event->registrations()->exists()) {
            return back()->with('error', 'Suppression impossible : des inscriptions existent. Annulez plutôt l’événement.');
        }

        $title = $event->title;
        $cover = $event->cover_image_path;
        $this->audit($request, 'admin.event.deleted', $event, ['title' => $title]);
        $event->delete();
        $this->deleteCover($cover);

        return redirect()->route('admin.events.index')->with('status', "Événement « {$title} » supprimé.");
    }

    /**
     * Un responsable de club ne voit que les événements de son club ; un responsable de périmètre, ceux de tout le périmètre.
     * Les événements du périmètre sans club restent réservés à ses responsables.
     */
    private function reach(Builder $query, Request $request): Builder
    {
        return MembershipResponsibility::of($request->user(), 'event.manage')->apply($query, 'scope', 'node_id');
    }

    private function authorizeEvent(Request $request, FoundationEvent $event): void
    {
        $this->authorizeScope($request, 'event.manage', $event->scope);

        abort_unless(
            MembershipResponsibility::of($request->user(), 'event.manage')->covers($event->scope, $event->node_id),
            403,
            'Cet élément est hors de votre périmètre.'
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Request $request, FoundationEvent $event): array
    {
        return [
            'event' => $event,
            'statuses' => self::STATUSES,
            'scopes' => $this->scopeOptions($request, 'event.manage'),
            'canBeGlobal' => $this->context($request)->isGlobal('event.manage'),
            'governorates' => Governorate::query()->orderBy('name')->pluck('name', 'id')->all(),
        ];
    }

    /** Enregistre, remplace ou retire la cover (disque public, dossier events/covers). */
    private function syncCover(Request $request, FoundationEvent $event): void
    {
        $old = $event->cover_image_path;

        if ($request->hasFile('cover')) {
            $event->update(['cover_image_path' => $request->file('cover')->store('events/covers', 'public')]);
            $this->deleteCover($old);
        } elseif ($request->boolean('cover_remove') && $old) {
            $event->update(['cover_image_path' => null]);
            $this->deleteCover($old);
        }
    }

    private function deleteCover(?string $path): void
    {
        // Seules les covers téléversées ici sont supprimées.
        if ($path && str_starts_with($path, 'events/covers/')) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $scope = $this->context($request)->scope('event.manage');

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'scope' => [$scope === [] ? 'nullable' : 'required', Rule::in(array_keys($this->scopeOptions($request, 'event.manage')))],
            'location' => ['nullable', 'string', 'max:255'],
            'governorate_id' => ['nullable', 'integer', Rule::exists('governorates', 'id')],
            'price' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'cover' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'registration_starts_at' => ['nullable', 'date'],
            'registration_ends_at' => ['nullable', 'date', 'after_or_equal:registration_starts_at'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'approval_required' => ['required', 'boolean'],
            'status' => ['required', Rule::in(array_keys(self::STATUSES))],
        ]);

        $data['approval_required'] = (bool) $data['approval_required'];
        unset($data['cover']);

        return $data;
    }
}
