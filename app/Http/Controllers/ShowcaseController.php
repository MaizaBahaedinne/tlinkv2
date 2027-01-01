<?php

namespace App\Http\Controllers;

use App\Models\AcademyCourse;
use App\Models\AcademyPlan;
use App\Models\ContactMessage;
use App\Models\FoundationEvent;
use App\Models\Partner;
use App\Models\ShowcasePage;
use App\Models\SiteNews;
use App\Models\StoreProduct;
use App\Support\Domains;
use App\Support\MemberModules;
use App\Support\OrgScopes;
use App\Support\PublicOrgChart;
use App\Support\Seo;
use App\Support\ShowcaseAccount;
use App\Support\ShowcaseImage;
use App\Support\Showcases;
use App\Support\SiteSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/** Pages vitrines publiques (T.Link, Messenger, Store, Academy et projets) : un seul modèle de page, aucune connexion requise. */
class ShowcaseController extends Controller
{
    /** La clé de la page et la langue viennent de la route. */
    public function show(Request $request): Response
    {
        return $this->page($request, (string) $request->route('showcase'), $request->route('locale'));
    }

    /** Racine de T.Link et de Messenger : la vitrine pour un visiteur, l'application pour un membre connecté. */
    public function root(Request $request): Response
    {
        if ($request->user() !== null) {
            return redirect()->to(Domains::homeUrl($request));
        }

        return $this->page($request, (string) $request->route('showcase'));
    }

    public function page(Request $request, string $key, ?string $locale = null): Response
    {
        $record = Showcases::record($key);

        if (! Showcases::isPublished($key)) {
            return $this->unpublished($key);
        }

        // Sans langue dans l'adresse, on prend celle du navigateur, comme la racine du site.
        $current = $locale ?? $request->getPreferredLanguage(array_keys(config('site.locales'))) ?? config('site.default_locale');
        app()->setLocale($current);
        URL::defaults(['locale' => $current]);

        $content = Showcases::localized($key, $record, $current);
        $scopes = Showcases::isApp($key) ? [] : OrgScopes::withDescendants($key);
        $name = Showcases::name($key, $current);
        $related = $this->newsAndEvents($record, $scopes);
        $preview = $this->preview($key);
        $questions = Showcases::questions($name, $content);
        $image = ShowcaseImage::url($key, $record);

        return response()->view('site.showcase.show', [
            'key' => $key,
            'scope' => Showcases::isApp($key) ? null : $key,
            'name' => $name,
            'content' => $content,
            'color' => Showcases::color($key, $record),
            'logo' => Showcases::logoUrl($key),
            'cover' => Showcases::coverUrl($key, $record),
            'gallery' => array_map(fn (string $path): string => Storage::disk('public')->url($path), $record->gallery ?? []),
            'partners' => Partner::query()->where('is_active', true)->whereKey($record->partner_ids ?? [])->orderBy('sort_order')->orderBy('id')->get(),
            'team' => $this->team($scopes),
            ...$related,
            ...$preview,
            'questions' => $questions,
            'action' => $this->mainAction($key, $current),
            'member' => $request->user()?->loadMissing('profile'),
            'loginUrl' => ShowcaseAccount::loginUrl($key, $current),
            'registerUrl' => ShowcaseAccount::registerUrl($key, $current),
            'site' => new SiteSettings,
            'title' => Showcases::seoTitle($name, $content),
            'description' => Showcases::seoDescription($name, $content),
            'image' => $image,
            'schema' => Seo::showcase($key, $name, $content, $questions, $image, $record?->updated_at, $related['upcomingEvents'], $preview['courses'] ?? collect()),
        ])->setVary('Accept-Language', false);
    }

    /** Image de partage ; si le serveur ne peut pas la dessiner, la photo ou le logo de la page. */
    public function image(string $showcase): Response
    {
        abort_unless(array_key_exists($showcase, Showcases::all()) && Showcases::isPublished($showcase), 404);

        $path = rescue(fn (): ?string => ShowcaseImage::path($showcase));

        return $path !== null
            ? Storage::disk('public')->response($path, null, ['Cache-Control' => 'public, max-age=604800'])
            : redirect()->to(Showcases::coverUrl($showcase, Showcases::record($showcase)) ?? asset('hero/hero-main.webp'));
    }

    public function contact(Request $request, string $showcase): RedirectResponse
    {
        abort_unless(Showcases::isPublished($showcase), 404);

        $locale = array_key_exists((string) $request->input('locale'), config('site.locales')) ? (string) $request->input('locale') : config('site.default_locale');
        app()->setLocale($locale);
        $back = Showcases::url($showcase, $locale).'#contact';

        try {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:120'],
                'email' => ['required', 'email:rfc', 'max:190'],
                'subject' => ['required', 'string', 'max:160'],
                'message' => ['required', 'string', 'min:10', 'max:3000'],
                'website' => ['nullable', 'max:0'], // piège à robots : un humain ne voit pas ce champ
            ], [
                'required' => __('site.validation.required'),
                'email' => __('site.validation.email'),
                'min' => __('site.validation.min'),
                'max' => __('site.validation.max'),
            ], collect(['name', 'email', 'subject', 'message'])->mapWithKeys(fn (string $field): array => [$field => __('site.contact.'.$field)])->all());
        } catch (ValidationException $exception) {
            throw $exception->redirectTo($back);
        }

        $message = ContactMessage::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'subject' => $data['subject'],
            'message' => $data['message'],
            'locale' => $locale,
            'showcase' => $showcase,
            'status' => 'new',
            'ip_address' => $request->ip(),
        ]);

        $this->copyToTeam($message);

        return redirect()->to($back)->with('contact_sent', true);
    }

    /** Copie à l'adresse du projet, une fois la réponse envoyée : une panne d'e-mail ne perd pas le message, déjà enregistré. */
    private function copyToTeam(ContactMessage $message): void
    {
        $address = Showcases::localized($message->showcase, Showcases::record($message->showcase), 'fr')['contact']['email'];

        if ($address === '') {
            return;
        }

        $name = Showcases::name($message->showcase, 'fr');

        defer(fn () => rescue(fn () => Mail::raw(
            "Message reçu sur la page {$name}.\n\nDe : {$message->name} <{$message->email}>\nObjet : {$message->subject}\n\n{$message->message}",
            fn (Message $mail) => $mail->to($address)->replyTo($message->email, $message->name)->subject("[{$name}] {$message->subject}"),
        )));
    }

    /** Page masquée : un projet garde sa fiche sur le site de la Fondation ; une application renvoie à sa connexion. */
    private function unpublished(string $key): Response
    {
        if (Showcases::isApp($key)) {
            return redirect()->to(Domains::url('app', route('login', [], false)));
        }

        return redirect()->route('site.projects.show', ['locale' => config('site.default_locale'), 'slug' => $key]);
    }

    /** @return array{label: string, url: string}|null null : pas encore ouvert */
    private function mainAction(string $key, string $locale): ?array
    {
        $member = auth()->check();

        return match (true) {
            $key === 'tlink' => $member
                ? ['label' => __('showcase.cta.open', ['name' => 'T.Link']), 'url' => Domains::url('app', route('home', [], false))]
                : ['label' => __('site.showcase.register'), 'url' => Domains::url('app', route('register', [], false))],
            $key === 'store' => MemberModules::isOpen('store') ? ['label' => __('site.showcase.store.cta_open'), 'url' => route('store.index')] : null,
            $key === 'academy' => MemberModules::isOpen('academy') ? ['label' => __('site.showcase.academy.cta'), 'url' => route('academy.index')] : null,
            $key === 'messenger' => MemberModules::isOpen('messenger') ? ['label' => __('showcase.cta.open', ['name' => 'Messenger']), 'url' => route('messenger.index')] : null,
            OrgScopes::openForMembership($key) => ['label' => __('showcase.cta.join'), 'url' => $member ? Domains::url('app', route('memberships.index', [], false)) : ShowcaseAccount::registerUrl($key, $locale)],
            default => ['label' => __('showcase.cta.contact'), 'url' => '#contact'],
        };
    }

    /**
     * Contenus rattachés au projet (par son périmètre), et ceux choisis dans l'administration.
     *
     * @param  array<int, string>  $scopes
     * @return array{news: mixed, upcomingEvents: mixed, pastEvents: mixed}
     */
    private function newsAndEvents(?ShowcasePage $record, array $scopes): array
    {
        $linked = fn (Builder $query, ?array $ids): Builder => $query->where(
            fn (Builder $inner) => $inner->whereIn('scope', $scopes)->orWhereIn('id', $ids ?? [])
        );
        $events = fn (array $statuses): Builder => $linked(FoundationEvent::query()->with('governorate')->whereIn('status', $statuses)->whereNotNull('starts_at'), $record?->event_ids);

        return [
            'news' => $linked(SiteNews::query()->visible(), $record?->news_ids)->limit(3)->get(),
            'upcomingEvents' => $events(['published'])->where('starts_at', '>=', now()->startOfDay())->orderBy('starts_at')->limit(6)->get(),
            'pastEvents' => $events(['published', 'completed'])->where('starts_at', '<', now()->startOfDay())->orderByDesc('starts_at')->limit(3)->get(),
        ];
    }

    /**
     * @param  array<int, string>  $scopes
     * @return array<int, array{name: string, role: string, photo: string|null}>
     */
    private function team(array $scopes): array
    {
        if ($scopes === []) {
            return [];
        }

        $groups = PublicOrgChart::teamByScope();

        return collect($scopes)
            ->flatMap(fn (string $scope) => $groups[$scope] ?? [])
            ->flatMap(fn ($node) => $node->assignments->filter(fn ($assignment) => $assignment->person !== null)->map(fn ($assignment): array => [
                'name' => $assignment->person->displayName(),
                'role' => (string) $node->title,
                'photo' => $assignment->person->photoUrl(),
            ]))
            ->values()->all();
    }

    /** @return array<string, mixed> aperçu du catalogue de la boutique ou d'Academy */
    private function preview(string $key): array
    {
        return match ($key) {
            'store' => ['products' => MemberModules::isOpen('store')
                ? StoreProduct::query()->where('is_active', true)
                    ->with(['category:id,name', 'variants' => fn ($query) => $query->where('is_active', true)])
                    ->orderByDesc('is_featured')->orderByDesc('id')->limit(8)->get()
                : collect()],
            'academy' => [
                'courses' => AcademyCourse::query()->where('status', 'published')->withCount(['modules', 'lessons'])->orderBy('sort_order')->orderBy('id')->limit(6)->get(),
                'plans' => AcademyPlan::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get(),
            ],
            default => [],
        };
    }
}
