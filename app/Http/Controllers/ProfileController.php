<?php

namespace App\Http\Controllers;

use App\Support\MemberProfile;
use App\Support\Participations;
use App\Support\ProfileOrganizations;
use App\Support\SkillList;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /** Sections du parcours dont le membre peut supprimer un bloc. */
    public const JOURNEY_SECTIONS = ['professional_experiences', 'educations', 'certifications', 'associative_experiences'];

    public function destroyJourneyEntry(Request $request, string $section, int $index): RedirectResponse
    {
        abort_unless(in_array($section, self::JOURNEY_SECTIONS, true), 404);

        $profile = $request->user()->profile()->firstOrCreate([]);
        $settings = is_array($profile->privacy_settings) ? $profile->privacy_settings : [];
        $rows = array_values(is_array($settings[$section] ?? null) ? $settings[$section] : []);

        abort_unless(array_key_exists($index, $rows), 404);

        unset($rows[$index]);
        $settings[$section] = array_values($rows);
        $profile->privacy_settings = $settings;
        $profile->save();

        return redirect()->to(route('profile.show').(self::tabOf($section) ?? ''))->with('status', 'Bloc supprimé de ton parcours.');
    }

    public function show(Request $request): View
    {
        $user = $request->user()->loadMissing('profile');
        $profile = $user->profile()->firstOrCreate([]);

        $organizations = new ProfileOrganizations;

        return view('profile.show', [
            'user' => $user,
            ...MemberProfile::for($user, $profile, $user),
            'companyOptions' => $organizations->companyOptions(),
            'schoolOptions' => $organizations->schoolOptions(),
            'clubOptions' => $organizations->clubOptions(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $section = (string) $request->input('section', 'basic');

        if ($section === 'media') {
            return $this->updateMedia($request);
        }

        if ($section !== 'basic') {
            return $this->updateSection($request, $section);
        }

        $data = $request->validate([
            'headline' => ['nullable', 'string', 'max:160'],
            'bio' => ['nullable', 'string', 'max:4000'],
            'experience' => ['nullable', 'string', 'max:4000'],
            'education' => ['nullable', 'string', 'max:4000'],
            'skills' => ['nullable', 'string', 'max:500'],
            'languages' => ['nullable', 'string', 'max:500'],
        ]);

        $profile = $request->user()->profile()->firstOrCreate([]);
        $profile->fill($data);
        $profile->save();

        return back()->with('status', 'Profil mis a jour.');
    }

    private function updateMedia(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'avatar' => ['nullable', 'file', 'image', 'max:5120'],
            'cover' => ['nullable', 'file', 'image', 'max:10240'],
        ]);

        $profile = $request->user()->profile()->firstOrCreate([]);

        if ($request->hasFile('avatar')) {
            if ($profile->photo_path && Storage::disk('public')->exists($profile->photo_path)) {
                Storage::disk('public')->delete($profile->photo_path);
            }

            $profile->photo_path = $request->file('avatar')->store('profiles/avatars', 'public');
        }

        if ($request->hasFile('cover')) {
            if ($profile->cover_path && Storage::disk('public')->exists($profile->cover_path)) {
                Storage::disk('public')->delete($profile->cover_path);
            }

            $profile->cover_path = $request->file('cover')->store('profiles/covers', 'public');
        }

        $profile->save();

        return back()->with('status', 'Photo de profil mise a jour.');
    }

    private function updateSection(Request $request, string $section): RedirectResponse
    {
        $profile = $request->user()->profile()->firstOrCreate([]);
        $settings = is_array($profile->privacy_settings) ? $profile->privacy_settings : [];

        if ($section === 'professional_experiences') {
            $data = $request->validate([
                'items' => ['nullable', 'array', 'max:25'],
                'items.*.company' => ['nullable', 'string', 'max:160'],
                'items.*.role' => ['nullable', 'string', 'max:160'],
                'items.*.start_date' => ['nullable', 'date'],
                'items.*.end_date' => ['nullable', 'date'],
                'items.*.description' => ['nullable', 'string', 'max:2000'],
            ]);

            $settings['professional_experiences'] = $this->cleanRows($data['items'] ?? [], ['company', 'role', 'start_date', 'end_date', 'description']);
        }

        if ($section === 'educations') {
            $data = $request->validate([
                'items' => ['nullable', 'array', 'max:25'],
                'items.*.degree_type' => ['nullable', 'string', 'max:80'],
                'items.*.diploma_name' => ['nullable', 'string', 'max:180'],
                'items.*.school' => ['nullable', 'string', 'max:180'],
                'items.*.start_date' => ['nullable', 'date'],
                'items.*.end_date' => ['nullable', 'date'],
            ]);

            $settings['educations'] = $this->cleanRows($data['items'] ?? [], ['degree_type', 'diploma_name', 'school', 'start_date', 'end_date']);
        }

        if ($section === 'certifications') {
            $data = $request->validate([
                'items' => ['nullable', 'array', 'max:25'],
                'items.*.name' => ['nullable', 'string', 'max:180'],
                'items.*.issuer' => ['nullable', 'string', 'max:160'],
                'items.*.date_obtained' => ['nullable', 'date'],
                'items.*.url' => ['nullable', 'url:http,https', 'max:300'],
            ]);

            $settings['certifications'] = $this->cleanRows($data['items'] ?? [], ['name', 'issuer', 'date_obtained', 'url']);
        }

        if ($section === 'associative_experiences') {
            $data = $request->validate([
                'items' => ['nullable', 'array', 'max:25'],
                'items.*.club_name' => ['nullable', 'string', 'max:160'],
                'items.*.role' => ['nullable', 'string', 'max:160'],
                'items.*.department' => ['nullable', 'string', 'max:160'],
                'items.*.start_date' => ['nullable', 'date'],
                'items.*.end_date' => ['nullable', 'date'],
                'items.*.description' => ['nullable', 'string', 'max:2000'],
            ]);

            $settings['associative_experiences'] = $this->cleanRows($data['items'] ?? [], ['club_name', 'role', 'department', 'start_date', 'end_date', 'description']);
        }

        if ($section === 'skill_keywords') {
            $data = $request->validate([
                'keywords' => ['nullable', 'string', 'max:2000'],
            ]);

            $settings['skill_keywords'] = SkillList::split($data['keywords'] ?? null);
        }

        if ($section === 'languages') {
            $data = $request->validate([
                'items' => ['nullable', 'array', 'max:25'],
                'items.*.name' => ['nullable', 'string', 'max:100'],
                'items.*.level' => ['nullable', 'string', 'max:20'],
            ]);

            $settings['languages'] = $this->cleanRows($data['items'] ?? [], ['name', 'level']);
        }

        if ($section === 'participations') {
            $request->validate(['hidden' => ['required', 'boolean']]);
            $settings[Participations::HIDDEN] = $request->boolean('hidden');
        }

        $profile->privacy_settings = (new ProfileOrganizations)->link($settings, $request->user()->id);
        $profile->save();

        $response = back()->with('status', 'Section mise a jour.');

        return ($tab = self::tabOf($section)) !== null ? $response->withFragment($tab) : $response;
    }

    /** Onglet du profil à rouvrir après l'enregistrement d'une section ; les autres sections sont visibles dans tous les onglets. */
    private static function tabOf(string $section): ?string
    {
        return match ($section) {
            'professional_experiences', 'associative_experiences' => '#experience',
            'participations' => '#parcours',
            default => null,
        };
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<int, string>  $keys
     * @return array<int, array<string, mixed>>
     */
    public static function cleanRows(array $rows, array $keys): array
    {
        return collect($rows)
            ->map(function (array $row) use ($keys): array {
                $clean = [];
                foreach ($keys as $key) {
                    $value = isset($row[$key]) ? trim((string) $row[$key]) : '';
                    $clean[$key] = $value;
                }

                return $clean;
            })
            ->filter(function (array $row): bool {
                foreach ($row as $value) {
                    if ($value !== '') {
                        return true;
                    }
                }

                return false;
            })
            ->values()
            ->all();
    }
}
