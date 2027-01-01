<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\Domains;
use App\Support\ShowcaseAccount;
use App\Support\Showcases;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Connexion et inscription d'un projet ou d'une application, à son adresse et à ses couleurs (le compte est celui de T.Link). */
class ShowcaseAuthController extends Controller
{
    public function login(Request $request): View|RedirectResponse
    {
        return $this->form($request, 'login');
    }

    public function register(Request $request): View|RedirectResponse
    {
        RegisterController::markOpened($request);

        return $this->form($request, 'register');
    }

    /**
     * @throws ValidationException
     */
    public function storeLogin(Request $request, LoginController $accounts): RedirectResponse
    {
        [$key, $locale] = $this->context($request);

        if ($request->user() === null) {
            $accounts->authenticate($request, __('showcase.auth.invalid'), $this->messages(), $this->attributes());
        }

        return redirect()->to(ShowcaseAccount::destination($request, $key, $locale));
    }

    /**
     * @throws ValidationException
     */
    public function storeAccount(Request $request, RegisterController $accounts): RedirectResponse
    {
        [$key, $locale] = $this->context($request);

        if ($request->user() === null) {
            $accounts->createAccount($request, __('showcase.auth.retry'), $this->messages(), $this->attributes());
        }

        return redirect()->to(ShowcaseAccount::destination($request, $key, $locale));
    }

    private function form(Request $request, string $mode): View|RedirectResponse
    {
        [$key, $locale] = $this->context($request);

        if ($key === 'tlink') {
            return redirect()->to(Domains::url('app', route($mode, [], false)));
        }

        if ($request->user() !== null) {
            return redirect()->to(ShowcaseAccount::destination($request, $key, $locale));
        }

        $record = Showcases::record($key);

        return view('site.showcase.auth', [
            'mode' => $mode,
            'key' => $key,
            'name' => Showcases::name($key, $locale),
            'color' => Showcases::color($key, $record),
            'logo' => Showcases::logoUrl($key),
            'cover' => Showcases::coverUrl($key, $record),
            'tagline' => Showcases::localized($key, $record, $locale)['tagline'],
            'providers' => SocialAuthController::enabled(),
        ]);
    }

    /** @return array{0: string, 1: string} page et langue */
    private function context(Request $request): array
    {
        $key = (string) $request->route('showcase');
        abort_unless(array_key_exists($key, Showcases::all()) && Showcases::isPublished($key), 404);

        $locale = ShowcaseAccount::locale($request);
        app()->setLocale($locale);
        URL::defaults(['locale' => $locale]);

        return [$key, $locale];
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'required' => __('site.validation.required'),
            'email' => __('site.validation.email'),
            'max' => __('site.validation.max'),
            'unique' => __('showcase.auth.taken'),
            'confirmed' => __('showcase.auth.mismatch'),
            'password.min' => __('site.validation.min'),
        ];
    }

    /** @return array<string, string> */
    private function attributes(): array
    {
        return collect(['email', 'password', 'first_name', 'last_name'])
            ->mapWithKeys(fn (string $field): array => [$field => __('showcase.auth.'.$field)])->all();
    }
}
