<?php

namespace Aura\Base\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SwitchTeamController extends Controller
{
    /**
     * Update the authenticated user's current team.
     */
    public function update(Request $request): RedirectResponse
    {
        abort_unless(config('aura.teams'), 404);

        $validated = $request->validate(['team_id' => ['required', 'integer']]);
        $team = app(config('aura.resources.team'))::findOrFail($validated['team_id']);

        if (! $request->user()->switchTeam($team)) {
            abort(403);
        }

        return redirect(route('aura.dashboard'), 303);
    }
}
