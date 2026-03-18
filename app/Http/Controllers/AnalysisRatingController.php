<?php

namespace App\Http\Controllers;

use App\Models\Analysis;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AnalysisRatingController extends Controller
{
    public function update(Request $request, Analysis $analysis): RedirectResponse
    {
        $asset = $analysis->asset;

        abort_unless(
            $request->user()->belongsToTeam($asset->team),
            403,
            'You do not have access to this analysis.'
        );

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'in:-1,1'],
            'rating_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $analysis->update($validated);

        return redirect()->back()->with('success', 'Rating saved.');
    }
}
