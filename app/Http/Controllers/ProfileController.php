<?php

namespace App\Http\Controllers;

use App\Actions\Account\AnonymizeUser;
use App\Actions\Account\ExportUserData;
use App\Http\Requests\ProfileUpdateRequest;
use App\Support\Cpf;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

/** Minha conta → Meus dados, senha, comunicação e privacidade (docs/03 §3.7, docs/08). */
class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'status' => session('status'),
            'profile' => [
                'name' => $user->name,
                'email' => $user->email,
                'cpf' => Cpf::format($user->cpf),
                'phone' => $user->phone,
                'birth_date' => $user->birth_date?->toDateString(),
                'marketing_opt_in' => $user->marketing_opt_in,
                'has_password' => $user->password !== null,
                'google' => $user->google_id !== null,
            ],
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        if ($data['marketing_opt_in'] !== $user->marketing_opt_in) {
            $data['marketing_opt_in_at'] = $data['marketing_opt_in'] ? now() : null;
        }

        $user->fill($data);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return Redirect::route('profile.edit')->with('success', 'Dados atualizados.');
    }

    public function export(Request $request, ExportUserData $export): JsonResponse
    {
        return response()->json($export->handle($request->user()), 200, [
            'Content-Disposition' => 'attachment; filename="meus-dados.json"',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    public function destroy(Request $request, AnonymizeUser $anonymize): RedirectResponse
    {
        $user = $request->user();

        // Google-only accounts have no password: they confirm by typing EXCLUIR.
        $request->validate($user->password !== null
            ? ['password' => ['required', 'current_password']]
            : ['confirmation' => ['required', 'in:EXCLUIR']], [
                'confirmation.in' => 'Digite EXCLUIR para confirmar.',
            ]);

        Auth::logout();
        $anonymize->handle($user);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/')->with('success', 'Sua conta foi excluída e seus dados pessoais foram apagados.');
    }
}
