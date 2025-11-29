<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Services\AssetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AssetController extends Controller
{
    public function __construct(
        protected AssetService $assetService
    ) {}

    public function index(Request $request): Response
    {
        $team = $request->user()->currentTeam;

        $assets = Asset::where('team_id', $team->id)
            ->with('user')
            ->latest()
            ->paginate(12);

        // Add URLs to each asset
        $assets->getCollection()->transform(function ($asset) {
            $asset->url = $this->assetService->getUrl($asset);
            $asset->thumbnail_url = $this->assetService->getThumbnailUrl($asset);
            return $asset;
        });

        return Inertia::render('Assets/Index', [
            'assets' => $assets,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Assets/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'type' => ['required', 'in:file,url'],
            'file' => ['required_if:type,file', 'file', 'max:10240', 'mimes:jpeg,png,jpg,gif,webp,pdf,html'],
            'url' => ['required_if:type,url', 'nullable', 'url'],
        ]);

        $team = $request->user()->currentTeam;
        $user = $request->user();

        if ($validated['type'] === 'url' && $validated['url']) {
            $asset = $this->assetService->uploadFromUrl(
                $validated['url'],
                $team,
                $user,
                ['name' => $validated['name'] ?? null]
            );

            // TODO: Dispatch job to capture screenshot
        } else {
            $asset = $this->assetService->upload(
                $request->file('file'),
                $team,
                $user,
                ['name' => $validated['name'] ?? null]
            );
        }

        return redirect()->route('assets.show', $asset)
            ->with('success', 'Asset uploaded successfully.');
    }

    public function show(Asset $asset): Response
    {
        $this->authorize('view', $asset);

        $asset->load(['user', 'tests', 'latestAnalysis']);
        $asset->url = $this->assetService->getUrl($asset);
        $asset->thumbnail_url = $this->assetService->getThumbnailUrl($asset);

        return Inertia::render('Assets/Show', [
            'asset' => $asset,
        ]);
    }

    public function edit(Asset $asset): Response
    {
        $this->authorize('update', $asset);

        return Inertia::render('Assets/Edit', [
            'asset' => $asset,
        ]);
    }

    public function update(Request $request, Asset $asset): RedirectResponse
    {
        $this->authorize('update', $asset);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $asset->update($validated);

        return redirect()->route('assets.show', $asset)
            ->with('success', 'Asset updated successfully.');
    }

    public function destroy(Asset $asset): RedirectResponse
    {
        $this->authorize('delete', $asset);

        $this->assetService->delete($asset);

        return redirect()->route('assets.index')
            ->with('success', 'Asset deleted successfully.');
    }

    public function analyze(Asset $asset): RedirectResponse
    {
        $this->authorize('update', $asset);

        // TODO: Dispatch AI analysis job
        $this->assetService->updateStatus($asset, 'processing');

        return redirect()->route('assets.show', $asset)
            ->with('success', 'Analysis started.');
    }
}
