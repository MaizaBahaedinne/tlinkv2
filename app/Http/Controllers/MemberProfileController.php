<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\MemberProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Profil d'un autre membre, en lecture seule. Aucune coordonnée (e-mail, téléphone, CIN, adresse) n'est exposée.
 */
class MemberProfileController extends Controller
{
    public function show(Request $request, User $user): View|RedirectResponse
    {
        if ($request->user()->is($user)) {
            return redirect()->route('profile.show');
        }

        abort_unless($user->is_active, 404);

        return view('profile.member', [
            'member' => $user,
            ...MemberProfile::for($user, $user->profile()->firstOrNew([]), $request->user()),
        ]);
    }

    /** Suite des publications du membre, demandée par « Voir plus de publications » ; sans repère, les premières. */
    public function posts(Request $request, User $user): JsonResponse
    {
        abort_unless($user->is_active, 404);

        $data = $request->validate(['avant' => ['nullable', 'integer', 'min:1']]);

        return response()->json(MemberProfile::posts($user, $request->user(), isset($data['avant']) ? (int) $data['avant'] : null));
    }
}
