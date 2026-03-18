<?php

namespace App\Http\Controllers;

use App\Jobs\AnalyzeAsset;
use App\Jobs\GenerateScreenshot;
use App\Models\Analysis;
use App\Models\Asset;
use App\Models\Team;
use App\Services\AssetService;
use App\Services\GoalTrackingService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AssetController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected AssetService $assetService
    ) {}

    public function portfolio(Request $request): Response
    {
        $team = $request->user()->currentTeam;

        $assets = Asset::where('team_id', $team->id)
            ->with(['latestAnalysis', 'analyses' => function ($q) {
                $q->where('status', 'complete')
                    ->whereNotNull('overall_score')
                    ->orderBy('created_at')
                    ->select(['id', 'asset_id', 'overall_score', 'created_at']);
            }])
            ->withCount('tests')
            ->latest()
            ->get();

        // Map score trajectories
        $portfolioData = $assets->map(function ($asset) {
            return [
                'id' => $asset->id,
                'name' => $asset->name,
                'type' => $asset->type,
                'status' => $asset->status,
                'url' => $asset->url,
                'thumbnail_url' => $asset->thumbnail_url,
                'tests_count' => $asset->tests_count,
                'latest_score' => $asset->latestAnalysis?->overall_score,
                'score_history' => $asset->analyses->pluck('overall_score')->values()->toArray(),
                'created_at' => $asset->created_at,
            ];
        });

        return Inertia::render('Assets/Portfolio', [
            'assets' => $portfolioData,
        ]);
    }

    public function index(Request $request): Response
    {
        $team = $request->user()->currentTeam;

        $assets = Asset::where('team_id', $team->id)
            ->with('user')
            ->latest()
            ->paginate(12);

        return Inertia::render('Assets/Index', [
            'assets' => $assets,
        ]);
    }

    public function create(Request $request): Response
    {
        $parentAsset = null;
        if ($request->query('parent_id')) {
            $parentAsset = Asset::where('team_id', $request->user()->currentTeam->id)
                ->find($request->query('parent_id'));
        }

        return Inertia::render('Assets/Create', [
            'parentAsset' => $parentAsset,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'type' => ['required', 'in:file,url'],
            'file' => ['required_if:type,file', 'file', 'max:10240', 'mimes:jpeg,png,jpg,gif,webp,pdf,html'],
            'url' => ['required_if:type,url', 'nullable', 'url'],
            'parent_asset_id' => ['nullable', 'exists:assets,id'],
            'goal_type' => ['nullable', 'string', 'in:cta_click,whatsapp_lead,form_signup,awareness,engagement'],
        ]);

        $team = $request->user()->currentTeam;
        $user = $request->user();

        $attributes = [
            'name' => $validated['name'] ?? null,
            'parent_asset_id' => $validated['parent_asset_id'] ?? null,
            'goal_type' => $validated['goal_type'] ?? null,
        ];

        if ($validated['type'] === 'url' && $validated['url']) {
            $asset = $this->assetService->uploadFromUrl(
                $validated['url'],
                $team,
                $user,
                $attributes
            );

            // Dispatch job to capture screenshot
            GenerateScreenshot::dispatch($asset);
        } else {
            $asset = $this->assetService->upload(
                $request->file('file'),
                $team,
                $user,
                $attributes
            );

            // Auto-analyze if team setting is enabled (file uploads only — URL assets need screenshot first)
            if ($team->auto_analyze_on_upload) {
                $this->assetService->updateStatus($asset, 'processing');
                AnalyzeAsset::dispatch($asset);
            }
        }

        return redirect()->route('assets.show', $asset)
            ->with('success', 'Asset uploaded successfully.');
    }

    public function show(Asset $asset): Response
    {
        $this->authorize('view', $asset);

        $asset->load(['user', 'tests', 'analyses.feedbackItems', 'latestAnalysis.feedbackItems', 'parent.latestAnalysis', 'revisions']);

        $scoreHistory = $asset->analyses()
            ->where('status', 'complete')
            ->whereNotNull('overall_score')
            ->orderBy('created_at')
            ->pluck('overall_score')
            ->values()
            ->toArray();

        // Compute goal metrics if asset has goal + real test data
        $goalMetrics = null;
        if ($asset->hasGoal()) {
            $latestTest = $asset->tests()
                ->whereHas('completedSessions')
                ->latest()
                ->first();

            if ($latestTest) {
                $goalMetrics = app(GoalTrackingService::class)->computeMetrics($latestTest, $asset);
            }
        }

        // Load improvement suggestions from cache + generated images
        $improvementSuggestions = $asset->latestAnalysis?->improvement_suggestions ?? [];
        $generatedImages = $asset->generatedImages()->latest()->limit(5)->get();

        return Inertia::render('Assets/Show', [
            'asset' => $asset,
            'availableModels' => Team::availableAiModels(),
            'teamModel' => $asset->team->aiModel(),
            'scoreHistory' => $scoreHistory,
            'goalMetrics' => $goalMetrics,
            'improvementSuggestions' => $improvementSuggestions,
            'generatedImages' => $generatedImages,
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
            'goal_type' => ['nullable', 'string', 'in:cta_click,whatsapp_lead,form_signup,awareness,engagement'],
            'goal_regions' => ['nullable', 'array', 'max:5'],
            'goal_regions.*.x' => ['required', 'numeric', 'min:0', 'max:1'],
            'goal_regions.*.y' => ['required', 'numeric', 'min:0', 'max:1'],
            'goal_regions.*.width' => ['required', 'numeric', 'min:0', 'max:1'],
            'goal_regions.*.height' => ['required', 'numeric', 'min:0', 'max:1'],
            'goal_regions.*.label' => ['nullable', 'string', 'max:100'],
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

    public function analyze(Request $request, Asset $asset): RedirectResponse
    {
        $this->authorize('update', $asset);

        $validated = $request->validate([
            'model' => ['nullable', 'string', Team::aiModelValidationRule()],
        ]);

        $model = $validated['model'] ?? null;

        $hasInProgress = Analysis::where('asset_id', $asset->id)
            ->when($model, fn ($q) => $q->where('model', $model))
            ->whereIn('status', ['queued', 'processing'])
            ->exists();

        if ($hasInProgress) {
            return redirect()->route('assets.show', $asset)
                ->with('info', 'Analysis is already in progress.');
        }

        $this->assetService->updateStatus($asset, 'processing');
        AnalyzeAsset::dispatch($asset, $model);

        return redirect()->route('assets.show', $asset)
            ->with('success', 'Analysis started.');
    }

    public function evaluate(Request $request, Asset $asset): RedirectResponse
    {
        $this->authorize('update', $asset);

        $validated = $request->validate([
            'models' => ['required', 'array', 'min:2', 'max:5'],
            'models.*' => ['required', 'string', Team::aiModelValidationRule()],
        ]);

        $this->assetService->updateStatus($asset, 'processing');

        foreach ($validated['models'] as $model) {
            AnalyzeAsset::dispatch($asset, $model);
        }

        return redirect()->route('assets.show', $asset)
            ->with('success', 'Evaluation started with '.count($validated['models']).' models.');
    }
}
