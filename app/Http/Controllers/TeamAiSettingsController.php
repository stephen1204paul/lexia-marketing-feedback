<?php

namespace App\Http\Controllers;

use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TeamAiSettingsController extends Controller
{
    public function update(Request $request, Team $team): RedirectResponse
    {
        abort_unless(
            $request->user()->ownsTeam($team),
            403,
            'Only the team owner can update AI settings.'
        );

        $validated = $request->validate([
            'ai_model' => ['required', 'string', Team::aiModelValidationRule()],
            'auto_analyze_on_upload' => ['sometimes', 'boolean'],
        ]);

        $team->update($validated);

        return redirect()->back()->with('success', 'AI model updated.');
    }
}
