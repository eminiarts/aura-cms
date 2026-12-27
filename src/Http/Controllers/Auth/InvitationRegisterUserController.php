<?php

namespace Aura\Base\Http\Controllers\Auth;

use Aura\Base\Http\Controllers\Controller;
use Aura\Base\Resources\Role;
use Aura\Base\Resources\Team;
use Aura\Base\Resources\TeamInvitation;
use Aura\Base\Resources\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InvitationRegisterUserController extends Controller
{
    public function create(Request $request, Team $team, TeamInvitation $teamInvitation): View
    {
        abort_unless(config('aura.auth.user_invitations') && $teamInvitation->team_id == $team->id, 404);

        // An email that already has an account must accept the invitation, not
        // register a second one — refuse the register form outright (the mail
        // routes existing accounts to the accept link anyway).
        abort_if($this->emailAlreadyRegistered($teamInvitation->email), 403);

        return view('aura::auth.user_invitation', [
            'team' => $team,
            'teamInvitation' => $teamInvitation,
        ]);
    }

    /** @throws ValidationException */
    public function store(Request $request, Team $team, TeamInvitation $teamInvitation): RedirectResponse
    {
        abort_if(! config('aura.auth.user_invitations'), 404);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = DB::transaction(function () use ($request, $team, $teamInvitation): User {
            $invitation = $team->teamInvitations()->lockForUpdate()->findOrFail($teamInvitation->id);
            $role = Role::withoutGlobalScopes()->visibleToTeam($team->id)->findOrFail($invitation->role);

            abort_if($this->emailAlreadyRegistered($invitation->email), 403);

            $user = app(config('aura.resources.user'))::create([
                'name' => $request->name,
                'email' => $invitation->email,
                'password' => $request->password,
                'current_team_id' => $team->id,
            ]);

            // Keep the signed invitation's original role ID, just as for an
            // existing member. A later team override applies at permission check.
            $user->roles()->attach($role->id, ['team_id' => $team->id]);
            $invitation->delete();

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        return redirect(config('aura.auth.redirect'));
    }

    protected function emailAlreadyRegistered(?string $email): bool
    {
        if ($email === null || $email === '') {
            return false;
        }

        return app(config('aura.resources.user'))->newQueryWithoutScopes()
            ->whereEmailMatches($email)
            ->exists();
    }
}
