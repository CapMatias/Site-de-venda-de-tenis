<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InviteMemberRequest;
use App\Http\Requests\Admin\RoleRequest;
use App\Models\User;
use App\Notifications\TeamInvitation;
use App\Services\Audit;
use App\Support\AdminPermissions;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

/** Equipe e perfis (users.manage, docs/06). */
class TeamController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Team', [
            'members' => User::query()->where('is_staff', true)->with('roles')->orderBy('name')->get()
                ->map(fn (User $user) => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->getRoleNames()->first(),
                    'two_factor' => $user->hasEnabledTwoFactorAuthentication(),
                    'active' => $user->deactivated_at === null,
                ]),
            'roles' => Role::query()->with('permissions:id,name')->orderBy('id')->get()->map(fn (Role $role) => [
                'id' => $role->id,
                'name' => $role->name,
                'locked' => $role->name === AdminPermissions::ADMIN_ROLE,
                'permissions' => $role->permissions->pluck('name'),
            ]),
            'permissions' => collect(AdminPermissions::LABELS)->map(fn (string $label, string $name) => ['name' => $name, 'label' => $label])->values(),
        ]);
    }

    public function invite(InviteMemberRequest $request): RedirectResponse
    {
        $user = User::query()->firstWhere('email', $request->string('email')->lower()->toString());
        $isNew = $user === null;

        if ($isNew) {
            $user = new User(['name' => $request->string('name')->toString(), 'email' => $request->string('email')->lower()->toString(), 'password' => Str::password(40)]);
            $user->email_verified_at = now(); // the password link proves the address
        }
        $user->forceFill(['is_staff' => true, 'deactivated_at' => null])->save();
        $user->syncRoles([$request->string('role')->toString()]);

        $url = $isNew ? route('password.reset', ['token' => Password::createToken($user), 'email' => $user->email]) : null;
        $user->notify(new TeamInvitation($request->string('role')->toString(), $url));
        Audit::log('team.invited', $user, [], ['email' => $user->email, 'role' => $request->string('role')->toString()]);

        return back()->with('success', "Convite enviado para {$user->email}.");
    }

    public function update(Request $request, #[CurrentUser] User $me, User $member): RedirectResponse
    {
        abort_unless($member->is_staff, 404);
        $data = $request->validate([
            'role' => ['sometimes', 'string', 'exists:roles,name'],
            'active' => ['sometimes', 'boolean'],
            'reset_two_factor' => ['sometimes', 'accepted'],
        ]);
        abort_if($member->is($me) && (isset($data['role']) || isset($data['active'])), 422, 'Você não pode alterar o próprio perfil ou desativar a si mesmo.');

        if (isset($data['role'])) {
            $before = $member->roles->pluck('name')->all();
            $member->syncRoles([$data['role']]);
            Audit::log('team.role_changed', $member, ['roles' => $before], ['roles' => [$data['role']]]);
        }
        if (isset($data['active'])) {
            // A fresh remember token also kills "lembrar de mim" cookies.
            $member->forceFill(['deactivated_at' => $data['active'] ? null : now(), 'remember_token' => Str::random(60)])->save();
            Audit::log($data['active'] ? 'team.reactivated' : 'team.deactivated', $member);
        }
        if (isset($data['reset_two_factor'])) {
            $member->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
            Audit::log('team.two_factor_reset', $member);
        }

        return back()->with('success', 'Equipe atualizada.');
    }

    public function remove(#[CurrentUser] User $me, User $member): RedirectResponse
    {
        abort_if($member->is($me), 422, 'Você não pode remover a si mesmo.');
        $member->syncRoles([]);
        $member->forceFill(['is_staff' => false, 'two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])->save();
        Audit::log('team.removed', $member);

        return back()->with('success', "{$member->name} não faz mais parte da equipe.");
    }

    public function storeRole(RoleRequest $request): RedirectResponse
    {
        /** @var Role $role */
        $role = Role::create(['name' => $request->string('name')->toString(), 'guard_name' => 'web']);
        $role->syncPermissions($request->input('permissions', []));
        Audit::log('role.created', $role, [], ['name' => $role->name, 'permissions' => $request->input('permissions', [])]);

        return back()->with('success', 'Perfil criado.');
    }

    public function updateRole(RoleRequest $request, Role $role): RedirectResponse
    {
        abort_if($role->name === AdminPermissions::ADMIN_ROLE, 422, 'O perfil Administrador sempre tem todas as permissões.');
        $before = ['name' => $role->name, 'permissions' => $role->permissions->pluck('name')->all()];
        $role->update(['name' => $request->string('name')->toString()]);
        $role->syncPermissions($request->input('permissions', []));
        Audit::log('role.updated', $role, $before, ['name' => $role->name, 'permissions' => $request->input('permissions', [])]);

        return back()->with('success', 'Perfil atualizado.');
    }

    public function destroyRole(Role $role): RedirectResponse
    {
        abort_if($role->name === AdminPermissions::ADMIN_ROLE, 422);
        abort_if($role->users()->exists(), 422, 'Troque o perfil das pessoas antes de excluí-lo.');
        Audit::log('role.deleted', $role, ['name' => $role->name]);
        $role->delete();

        return back()->with('success', 'Perfil excluído.');
    }
}
