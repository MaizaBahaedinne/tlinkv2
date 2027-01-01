<?php

namespace App\Http\Controllers\Admin;

use App\Models\FoundationEvent;
use App\Models\Partner;
use App\Models\ShowcasePage;
use App\Models\SiteNews;
use App\Support\ShowcaseImage;
use App\Support\Showcases;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Pages vitrines : textes, chiffres, photos et couleur de chaque application et de chaque projet. */
class ShowcaseController extends AdminController
{
    private const FILES_DIR = 'showcases';

    public function index(): View
    {
        $records = ShowcasePage::query()->get()->keyBy('key');

        return view('admin.showcases.index', [
            'pages' => collect(Showcases::all())->map(fn (string $name, string $key): array => [
                'key' => $key,
                'name' => $name,
                'logo' => Showcases::logoUrl($key),
                'isApp' => Showcases::isApp($key),
                'published' => Showcases::isPublished($key),
                'url' => Showcases::url($key, 'fr'),
                'missing' => Showcases::missing($key, $records->get($key)),
                'updatedAt' => $records->get($key)?->updated_at,
            ]),
        ]);
    }

    public function edit(string $showcase): View
    {
        $this->assertKnown($showcase);
        $record = Showcases::record($showcase);

        return view('admin.showcases.form', [
            'key' => $showcase,
            'name' => Showcases::name($showcase, 'fr'),
            'record' => $record,
            'content' => Showcases::content($showcase, $record),
            'color' => Showcases::color($showcase, $record),
            'cover' => $record?->cover_path ? Storage::disk('public')->url($record->cover_path) : null,
            'published' => Showcases::isPublished($showcase),
            'shareImage' => ShowcaseImage::url($showcase, $record),
            'url' => Showcases::url($showcase, 'fr'),
            'locales' => config('site.locales'),
            'partners' => Partner::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->pluck('name', 'id'),
            'news' => $this->choices(SiteNews::query()->visible()->limit(40)->get(), SiteNews::query()->whereKey($record->news_ids ?? [])->get(), fn (SiteNews $item): string => $item->text('title')),
            'events' => $this->choices(
                FoundationEvent::query()->whereIn('status', ['published', 'completed'])->whereNotNull('starts_at')->orderByDesc('starts_at')->limit(40)->get(),
                FoundationEvent::query()->whereKey($record->event_ids ?? [])->get(),
                fn (FoundationEvent $event): string => $event->title.($event->starts_at ? ' ('.$event->starts_at->format('d/m/Y').')' : ''),
            ),
        ]);
    }

    public function update(Request $request, string $showcase): RedirectResponse
    {
        $this->assertKnown($showcase);

        $data = $this->validated($request);
        $record = Showcases::record($showcase) ?? new ShowcasePage(['key' => $showcase]);
        $before = [...($record->gallery ?? []), $record->cover_path];

        $kept = array_values(array_diff($record->gallery ?? [], $request->input('gallery_remove', [])));
        $added = array_map(fn ($file): string => $file->store(self::FILES_DIR, 'public'), $request->file('photos', []));
        $cover = $record->cover_path;

        if ($request->hasFile('cover')) {
            $cover = $request->file('cover')->store(self::FILES_DIR, 'public');
        } elseif ($request->boolean('cover_remove')) {
            $cover = null;
        }

        $record->fill([
            'content' => $this->content($data),
            'color' => strtolower($data['color']),
            'cover_path' => $cover,
            'gallery' => array_slice([...$kept, ...$added], 0, ShowcasePage::MAX_PHOTOS),
            'partner_ids' => $this->ids($data['partner_ids'] ?? []),
            'news_ids' => $this->ids($data['news_ids'] ?? []),
            'event_ids' => $this->ids($data['event_ids'] ?? []),
            'is_published' => $request->boolean('is_published'),
        ])->save();

        // Fichiers qui ne servent plus, y compris les photos au-delà du maximum.
        $this->deleteFiles(array_diff([...$before, ...$added], [...$record->gallery, $record->cover_path]));
        $this->audit($request, 'admin.showcase.updated', $record, ['page' => $showcase, 'published' => $record->is_published]);

        return redirect()->route('admin.showcases.edit', $showcase)->with('status', 'Page vitrine enregistrée.');
    }

    /** Efface le contenu saisi : la page reprend ses textes de départ. */
    public function destroy(Request $request, string $showcase): RedirectResponse
    {
        $this->assertKnown($showcase);
        $record = ShowcasePage::query()->where('key', $showcase)->firstOrFail();

        $this->audit($request, 'admin.showcase.deleted', $record, ['page' => $showcase]);
        $record->delete();
        $this->deleteFiles([...($record->gallery ?? []), $record->cover_path]);

        return redirect()->route('admin.showcases.index')->with('status', 'Page remise à zéro.');
    }

    private function assertKnown(string $key): void
    {
        abort_unless(array_key_exists($key, Showcases::all()), 404);
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $rules = [
            'color' => ['required', 'regex:/^#[0-9a-f]{6}$/i', function (string $attribute, mixed $value, Closure $fail): void {
                if (preg_match('/^#[0-9a-f]{6}$/i', (string) $value) === 1 && Showcases::contrastWithWhite((string) $value) < 4.5) {
                    $fail('Cette couleur est trop claire : le texte blanc des boutons ne serait pas lisible. Choisissez une nuance plus foncée.');
                }
            }],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'photos' => ['nullable', 'array', 'max:'.ShowcasePage::MAX_PHOTOS],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'gallery_remove' => ['nullable', 'array'],
            'gallery_remove.*' => ['string'],
            'contact.email' => ['nullable', 'email:rfc', 'max:190'],
            'contact.phone' => ['nullable', 'string', 'max:40'],
            'partner_ids' => ['nullable', 'array'],
            'partner_ids.*' => ['integer', 'exists:partners,id'],
            'news_ids' => ['nullable', 'array'],
            'news_ids.*' => ['integer', 'exists:site_news,id'],
            'event_ids' => ['nullable', 'array'],
            'event_ids.*' => ['integer', 'exists:foundation_events,id'],
        ];

        foreach (Showcases::NETWORKS as $network => [$name, , $domains]) {
            $rules['contact.'.$network] = ['nullable', 'url:http,https', 'max:255', function (string $attribute, mixed $value, Closure $fail) use ($name, $domains): void {
                if (! Str::endsWith('.'.strtolower((string) parse_url((string) $value, PHP_URL_HOST)), array_map(fn (string $domain): string => '.'.$domain, $domains))) {
                    $fail("Ce lien n’est pas une page {$name}.");
                }
            }];
        }

        foreach (Showcases::TEXTS + Showcases::SEO as $field => [, $max]) {
            $rules[$field] = ['nullable', 'array'];
            $rules[$field.'.*'] = ['nullable', 'string', 'max:'.$max];
        }

        foreach (Showcases::LISTS as $list => $definition) {
            $rules[$list] = ['nullable', 'array', 'max:'.$definition['max']];

            foreach ($definition['texts'] as $field => [, $max]) {
                $rules["{$list}.*.{$field}"] = ['nullable', 'array'];
                $rules["{$list}.*.{$field}.*"] = ['nullable', 'string', 'max:'.$max];
            }

            foreach ($definition['plain'] as $field => [, $max]) {
                $rules["{$list}.*.{$field}"] = $field === 'progress' ? ['nullable', 'integer', 'between:0,100'] : ['nullable', 'string', 'max:'.$max];
            }
        }

        return $request->validate($rules, [
            'goals.*.progress.*' => 'L’avancement est un nombre de 0 à 100.',
            'color.regex' => 'La couleur s’écrit sous la forme #7d0020.',
            'contact.*.url' => 'Collez l’adresse complète, qui commence par https://.',
            'max.string' => 'Ce texte est trop long (:max caractères maximum).',
        ]);
    }

    /**
     * Ne garde que les champs connus et les lignes dont le titre français est rempli.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function content(array $data): array
    {
        $localized = fn (mixed $values): array => array_map(fn ($text): string => trim((string) $text), Arr::only((array) $values, array_keys(config('site.locales'))));
        $content = [];

        foreach (array_keys(Showcases::TEXTS + Showcases::SEO) as $field) {
            $content[$field] = $localized($data[$field] ?? []);
        }

        foreach (Showcases::LISTS as $list => $definition) {
            $content[$list] = collect($data[$list] ?? [])
                ->map(fn (array $row): array => collect($definition['texts'])->map(fn ($field, string $name): array => $localized($row[$name] ?? []))->all()
                    + collect($definition['plain'])->map(fn ($field, string $name): string => trim((string) ($row[$name] ?? '')))->all())
                ->filter(fn (array $row): bool => ($row[$definition['required']]['fr'] ?? '') !== '' && ($list !== 'figures' || $row['value'] !== ''))
                ->values()->all();
        }

        $content['contact'] = array_map(fn ($value): string => trim((string) $value), Arr::only($data['contact'] ?? [], ['email', 'phone', ...array_keys(Showcases::NETWORKS)]));

        return $content;
    }

    /** @return array<int, int> */
    private function ids(array $values): array
    {
        return array_values(array_unique(array_map(intval(...), $values)));
    }

    /** Éléments récents, plus ceux déjà choisis même s'ils sont anciens. @return array<int, string> */
    private function choices($recent, $selected, Closure $label): array
    {
        return $selected->concat($recent)->unique('id')->mapWithKeys(fn ($item): array => [$item->id => $label($item)])->all();
    }

    /** @param  array<int, string|null>  $paths */
    private function deleteFiles(array $paths): void
    {
        Storage::disk('public')->delete(array_values(array_filter($paths, fn (?string $path): bool => $path !== null && str_starts_with($path, self::FILES_DIR.'/'))));
    }
}
