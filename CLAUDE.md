# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

Marketing Asset Feedback Platform with Heatmapping - users upload marketing assets and receive feedback through real user testing (webcam eye-tracking, mouse tracking) combined with AI-powered analysis.

See `plan.md` for complete technical specification and implementation roadmap.

## Development Commands

```bash
# Full dev environment (server + queue + logs + vite in parallel)
composer dev

# Individual commands
php artisan serve              # Laravel dev server
npm run dev                    # Vite dev server
php artisan queue:listen       # Queue worker
php artisan pail               # Log tail

# Testing
composer test                  # Run all tests
./vendor/bin/pest              # Run Pest directly
./vendor/bin/pest tests/Feature/ExampleTest.php              # Single test file
./vendor/bin/pest --filter="test_name"                       # Filter by name

# Code quality
./vendor/bin/pint              # Laravel Pint (code style fixer)

# Database
php artisan migrate            # Run migrations
php artisan migrate:fresh      # Drop all tables and re-migrate

# Initial setup
composer setup                 # Full project setup (install, key, migrate, npm)
```

## Tech Stack

- **Laravel 12** + Jetstream (teams) + Sanctum
- **Vue 3** + Composition API + Inertia.js
- **Tailwind CSS** with @tailwindcss/forms and @tailwindcss/typography
- **Pest** for testing
- **Konva.js** + **heatmap.js** for canvas/heatmap rendering
- **Pinia** for Vue state management

## Architecture

### Domain Model Relationships

```
Team
 └── Asset (marketing material: image, URL screenshot, PDF)
      └── Test (testing session configuration with share_token)
           └── TestSession (individual tester's session)
                ├── EyeTrackingEvent (gaze coordinates at ~30fps)
                └── MouseEvent (moves, clicks, scroll)
      └── Analysis (AI or real-data analysis results)
           └── FeedbackItem (individual recommendations)
      └── GeneratedImage (AI image generation preview → promotable to revision Asset)
```

### Key Models

- **Asset** (`app/Models/Asset.php`): Marketing materials with status workflow (pending → processing → analyzed/failed). Has `$appends = ['url', 'thumbnail_url']` accessors — **never manually assign URLs in controllers**. Supports revision tracking via `parent_asset_id` FK (`parent()` / `revisions()` relationships).
- **Test** (`app/Models/Test.php`): Shareable test configurations with auto-generated `share_token`, expiry, and target tester count
- **TestSession**: Individual tester sessions with calibration accuracy and device info
- **HeatmapData**: Aggregated heatmap data by type (eye_gaze, fixation, mouse_move, click, scroll)
- **GeneratedImage** (`app/Models/GeneratedImage.php`): AI-generated image previews with status workflow (queued → processing → complete/failed). Linked to Asset + Analysis. Has `promoted_asset_id` FK — set when user promotes preview to a full revision Asset. Same `url`/`thumbnail_url` appends pattern as Asset.

### Services Layer

Services go in `app/Services/`:
- `AssetService` - Upload handling and thumbnail generation

### Services Layer (continued)

- `GazeAnalysisService` - Computes fixations from raw eye tracking events (dispersion-threshold algorithm)
- `HeatmapService` - Generates aggregated 50x50 grid heatmaps by type (eye_gaze, fixation, mouse_move, click, scroll)
- `ScreenshotService` - Captures URL screenshots via Browsershot/Puppeteer
- `AiAnalysisService` - Multi-provider AI analysis (Anthropic + OpenRouter), creates Analysis + FeedbackItem records, dispatches `AnalysisCompleted` notification
- `InsightService` - Generates textual insights from 50x50 heatmap grids (quadrant analysis, hotspot detection, attention concentration via Gini coefficient)
- `ImprovementSuggestionService` - Synthesizes heatmap data + goal metrics + AI feedback into 3-7 prioritized improvement suggestions; caches on `analysis->improvement_suggestions`
- `ImageGenerationService` - AI image generation via Gemini/OpenRouter; stores previews as `GeneratedImage`, promotes to revision `Asset` via `promoteToRevision()`

### Routes Structure

- Auth routes via Jetstream/Fortify
- Protected routes under `auth:sanctum` middleware group
- Asset CRUD: `Route::resource('assets', AssetController::class)`
- Test CRUD: `Route::resource('tests', TestController::class)`
- Notification routes: index, mark read, mark all read
- Portfolio route: `/assets/portfolio` (team-wide asset table with score trajectories)
- Image generation: `/assets/{asset}/suggestions` (GET), `/assets/{asset}/generate-image` (POST), `/generated-images/{id}/promote` (POST)
- Public tester routes (no auth): `/t/{shareToken}` — landing, session, events, complete

## Key Technical Considerations

### High-Volume Event Data
Eye tracking generates ~1800 events/minute/user. Handle via:
- Client-side batching (send every 500ms or 100 events)
- Coordinates normalized to 0-1 range for viewport independence
- Background job processing

### Event Upload Pipeline Ownership
The composables (`useEyeTracking`, `useMouseTracking`) collect events into their reactive arrays. `Session.vue` owns the upload schedule via `setInterval(uploadEvents, 2000)` which calls `getBatch()` on each composable to drain and POST events. **Do not add batch timers inside the composables** — internal timers that call `sendBatch()` will drain events before the parent can read them, silently discarding data.

### WebGazer.js Gotchas
- **No confidence field**: WebGazer's gaze prediction returns `{x, y, eyeFeatures}` only. There is no `data.confidence` property. Confidence is derived from whether `eyeFeatures` exists and coordinates are in-viewport.
- **`begin()` can hang**: `webgazer.begin()` calls `getUserMedia()` which hangs indefinitely if camera permission is never resolved. Always wrap with `Promise.race` timeout (15s).
- **Video preview**: Call `showVideoPreview(false)` after `begin()` resolves, not before.
- **TF models**: WebGazer downloads ~3MB of TensorFlow.js models (blazeface, facemesh, iris) from Google/Kaggle on first use. Factor this into loading time.

### Frontend Structure

```
resources/js/
├── Pages/Assets/          # Asset CRUD (Index, Create, Show, Edit, Portfolio)
├── Pages/Tests/           # Test CRUD + heatmap analytics (Index, Create, Show, Edit)
├── Pages/Tester/          # Public tester flow (Landing, Session)
├── Pages/Notifications/   # Notification index
├── Components/Tracking/   # CalibrationScreen (9-point)
├── Components/AnalysisResults.vue  # AI analysis display (score, category tabs, feedback items)
├── Components/Heatmap/    # HeatmapViewer (mouse, click, eye_gaze, fixation types)
├── Components/HeatmapInsights.vue  # Textual insights from heatmap data
├── Components/Replay/     # SessionPlayer (timeline playback), GazeCursor (eye/mouse overlay)
├── Components/NotificationBell.vue # Header dropdown with unread count
├── Components/ScoreTrendChart.vue  # SVG sparkline for score trajectories
├── Components/StatusBadge.vue      # Reusable status badge
├── Components/ImprovementSuggestions.vue   # Data-backed improvement cards with generate button
├── Components/ImageGenerationModal.vue    # Mode selector (full redesign / edit region) + custom prompt
├── Components/GeneratedImagePreview.vue   # Side-by-side original vs generated + promote action
├── Components/ImprovementComparison.vue   # Before/after score comparison
├── Composables/useFormatters.js    # Shared: getStatusColor, getScoreColor, getAssetIcon, parseModelLabel, formatDate
├── Composables/useTrackingUtils.js # Shared: normalizeCoordinates, getTimestamp
└── Composables/           # useEyeTracking, useMouseTracking
```

## Gotchas & Learnings

### Pest: Tests using factories/facades must be Feature tests
`tests/Pest.php` only extends `TestCase` and applies `RefreshDatabase` for tests in `tests/Feature/`. Tests in `tests/Unit/` have no Laravel application — factories, `Storage`, `Http::fake()`, and facades will throw `BindingResolutionException`. If a test touches the database or Laravel services, it belongs in `tests/Feature/`.

### Inertia: Conditional polling with `usePoll`
`usePoll` with `autoStart: true` polls unconditionally. For conditional polling (e.g., only while `asset.status === 'processing'`), use `autoStart: false` and control via a Vue `watch` with `{ immediate: true }`:
```js
const { start, stop } = usePoll(3000, { only: ['asset'] }, { autoStart: false });
watch(isProcessing, (v) => v ? start() : stop(), { immediate: true });
```

### AI Models: Provider/model-id key format
Model identifiers use `provider/model-id` format throughout (config, DB, frontend). Examples: `anthropic/claude-sonnet-4-20250514`, `openrouter/openai/gpt-4o`. The `parseModelKey()` method splits on the **first** `/` only — so `openrouter/openai/gpt-4o` correctly splits into provider=`openrouter`, model=`openai/gpt-4o`. Config lives in `config/ai-models.php`, not `config/services.php`.

### Inertia: Sharing props with Jetstream internal pages
Jetstream renders Teams/Show via its own controller — you can't add custom props there. Use `HandleInertiaRequests::share()` with a lazy closure to make data available globally. Access via `usePage().props.yourProp` in Vue.

### Testing: New Inertia pages need `withoutVite()`
Feature tests for newly created Inertia page components will throw `ViteException: Unable to locate file in Vite manifest` if `npm run build` hasn't been run. Add `$this->withoutVite()` in the test's `beforeEach` to bypass Vite manifest resolution during testing.

### Auto-analyze: URL assets must chain after screenshot
When `auto_analyze_on_upload` is enabled on a team, file uploads dispatch `AnalyzeAsset` immediately in `AssetController::store()`. But URL assets have no `file_path` at upload time — `AiAnalysisService::resolveImage()` would fail. For URL assets, the auto-analyze dispatch lives in `GenerateScreenshot::handle()` **after** the screenshot is captured. Do not move it to the controller.

### Inertia shared props must be null-safe for public routes
`HandleInertiaRequests::share()` runs on every Inertia request, including unauthenticated tester portal routes (`/t/{shareToken}/*`). Any shared prop that touches `$request->user()` must guard with a null check: `fn () => $request->user() ? $request->user()->unreadNotifications()->count() : 0`. Without this, public pages will crash.

### AssetService silently drops new asset attributes
`AssetService::upload()` and `uploadFromUrl()` explicitly destructure known keys from the `$attributes` array (`name`, `parent_asset_id`, `goal_type`). Any new attribute added to assets must also be threaded through these methods — otherwise it gets silently ignored even though the controller passes it. When adding new asset fields, always update both `upload()` and `uploadFromUrl()` in `AssetService`.

### Testing: Float-to-int coercion in Inertia prop assertions
PHP floats like `1.0` become integer `1` after JSON serialization through Inertia. Strict assertions like `->where('prop', 1.0)` will fail because `1 !== 1.0`. Use integer values in assertions when the float happens to be a whole number.

### GeneratedImage: preview-then-promote, not direct Asset creation
Generated images are NOT immediately created as Asset records. They live as `GeneratedImage` previews. Only `ImageGenerationService::promoteToRevision()` creates a proper Asset with `parent_asset_id`, copying files to the standard asset path and inheriting `goal_type` + `goal_regions`. Do not bypass this by creating Assets directly from generation output.

### OpenRouter image responses: dual extraction required
OpenRouter models return generated images in two different formats depending on the model version: (1) structured array with `type: image_url` content parts, or (2) base64 data URLs embedded in text content. `ImageGenerationService::extractImageFromResponse()` handles both. If adding new image generation models, verify which format they use.

### Image generation config is separate from analysis models
Image generation models live under `config/ai-models.php` → `image_generation` (top-level key), NOT inside `providers.openrouter.models`. They have different defaults, higher `max_tokens`, and longer timeouts. The default model is set via `AI_IMAGE_GENERATION_MODEL` env var.

### PDF.js worker in Vite: use import.meta.url, not CDN
The PDF.js worker must be initialized with `new URL('pdfjs-dist/build/pdf.worker.mjs', import.meta.url).toString()`. The `.mjs` extension is required for ESM builds. Vite handles bundling automatically with this pattern. Do not use CDN URLs or relative paths.

### Verify frontend consumes new Inertia props
When adding props in a controller's `Inertia::render()`, always verify the Vue page declares them in `defineProps` and actually renders them. Inertia silently passes unused props without errors — this caused the `insights` prop on Tests/Show to go unrendered until explicitly wired in.

### Shared composables: import from useFormatters, not local definitions
Status colors, score colors, asset icons, model label parsing, and date formatting are defined in `Composables/useFormatters.js`. **Do not redefine these locally** in page/component scripts — import from the composable. Similarly, coordinate normalization and timestamp utils live in `Composables/useTrackingUtils.js`.

## Malaysian Market Focus

Platform includes cultural fit analysis targeting Malaysian SMEs:
- WhatsApp/contact visibility checks
- Local payment method presence
- Trust signal and relationship-building element analysis

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

The Laravel Boost guidelines are specifically curated by Laravel maintainers for this application. These guidelines should be followed closely to ensure the best experience when building Laravel applications.

## Foundational Context

This application is a Laravel application and its main Laravel ecosystems package & versions are below. You are an expert with them all. Ensure you abide by these specific packages & versions.

- php - 8.3.22
- inertiajs/inertia-laravel (INERTIA_LARAVEL) - v2
- laravel/fortify (FORTIFY) - v1
- laravel/framework (LARAVEL) - v12
- laravel/prompts (PROMPTS) - v0
- laravel/sanctum (SANCTUM) - v4
- tightenco/ziggy (ZIGGY) - v2
- laravel/boost (BOOST) - v2
- laravel/mcp (MCP) - v0
- laravel/pail (PAIL) - v1
- laravel/pint (PINT) - v1
- laravel/sail (SAIL) - v1
- pestphp/pest (PEST) - v3
- phpunit/phpunit (PHPUNIT) - v11
- @inertiajs/vue3 (INERTIA_VUE) - v2
- tailwindcss (TAILWINDCSS) - v3
- vue (VUE) - v3

## Skills Activation

This project has domain-specific skills available. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

- `pest-testing` — Tests applications using the Pest 3 PHP framework. Activates when writing tests, creating unit or feature tests, adding assertions, testing Livewire components, architecture testing, debugging test failures, working with datasets or mocking; or when the user mentions test, spec, TDD, expects, assertion, coverage, or needs to verify functionality works.
- `inertia-vue-development` — Develops Inertia.js v2 Vue client-side applications. Activates when creating Vue pages, forms, or navigation; using <Link>, <Form>, useForm, or router; working with deferred props, prefetching, or polling; or when user mentions Vue with Inertia, Vue pages, Vue forms, or Vue navigation.
- `tailwindcss-development` — Styles applications using Tailwind CSS v3 utilities. Activates when adding styles, restyling components, working with gradients, spacing, layout, flex, grid, responsive design, dark mode, colors, typography, or borders; or when the user mentions CSS, styling, classes, Tailwind, restyle, hero section, cards, buttons, or any visual/UI changes.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If the user doesn't see a frontend change reflected in the UI, it could mean they need to run `npm run build`, `npm run dev`, or `composer run dev`. Ask them.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

## Replies

- Be concise in your explanations - focus on what's important rather than explaining obvious details.

=== boost rules ===

# Laravel Boost

- Laravel Boost is an MCP server that comes with powerful tools designed specifically for this application. Use them.

## Artisan Commands

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`, `php artisan tinker --execute "..."`).
- Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.

## URLs

- Whenever you share a project URL with the user, you should use the `get-absolute-url` tool to ensure you're using the correct scheme, domain/IP, and port.

## Debugging

- Use the `database-query` tool when you only need to read from the database.
- Use the `database-schema` tool to inspect table structure before writing migrations or models.
- To execute PHP code for debugging, run `php artisan tinker --execute "your code here"` directly.
- To read configuration values, read the config files directly or run `php artisan config:show [key]`.
- To inspect routes, run `php artisan route:list` directly.
- To check environment variables, read the `.env` file directly.

## Reading Browser Logs With the `browser-logs` Tool

- You can read browser logs, errors, and exceptions using the `browser-logs` tool from Boost.
- Only recent browser logs will be useful - ignore old logs.

## Searching Documentation (Critically Important)

- Boost comes with a powerful `search-docs` tool you should use before trying other approaches when working with Laravel or Laravel ecosystem packages. This tool automatically passes a list of installed packages and their versions to the remote Boost API, so it returns only version-specific documentation for the user's circumstance. You should pass an array of packages to filter on if you know you need docs for particular packages.
- Search the documentation before making code changes to ensure we are taking the correct approach.
- Use multiple, broad, simple, topic-based queries at once. For example: `['rate limiting', 'routing rate limiting', 'routing']`. The most relevant results will be returned first.
- Do not add package names to queries; package information is already shared. For example, use `test resource table`, not `filament 4 test resource table`.

### Available Search Syntax

1. Simple Word Searches with auto-stemming - query=authentication - finds 'authenticate' and 'auth'.
2. Multiple Words (AND Logic) - query=rate limit - finds knowledge containing both "rate" AND "limit".
3. Quoted Phrases (Exact Position) - query="infinite scroll" - words must be adjacent and in that order.
4. Mixed Queries - query=middleware "rate limit" - "middleware" AND exact phrase "rate limit".
5. Multiple Queries - queries=["authentication", "middleware"] - ANY of these terms.

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.

## Constructors

- Use PHP 8 constructor property promotion in `__construct()`.
    - `public function __construct(public GitHub $github) { }`
- Do not allow empty `__construct()` methods with zero parameters unless the constructor is private.

## Type Declarations

- Always use explicit return type declarations for methods and functions.
- Use appropriate PHP type hints for method parameters.

<!-- Explicit Return Types and Method Params -->
```php
protected function isAccessible(User $user, ?string $path = null): bool
{
    ...
}
```

## Enums

- Typically, keys in an Enum should be TitleCase. For example: `FavoritePerson`, `BestLake`, `Monthly`.

## Comments

- Prefer PHPDoc blocks over inline comments. Never use comments within the code itself unless the logic is exceptionally complex.

## PHPDoc Blocks

- Add useful array shape type definitions when appropriate.

=== tests rules ===

# Test Enforcement

- Every change must be programmatically tested. Write a new test or update an existing test, then run the affected tests to make sure they pass.
- Run the minimum number of tests needed to ensure code quality and speed. Use `php artisan test --compact` with a specific filename or filter.

=== inertia-laravel/core rules ===

# Inertia

- Inertia creates fully client-side rendered SPAs without modern SPA complexity, leveraging existing server-side patterns.
- Components live in `resources/js/Pages` (unless specified in `vite.config.js`). Use `Inertia::render()` for server-side routing instead of Blade views.
- ALWAYS use `search-docs` tool for version-specific Inertia documentation and updated code examples.
- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

# Inertia v2

- Use all Inertia features from v1 and v2. Check the documentation before making changes to ensure the correct approach.
- New features: deferred props, infinite scroll, merging props, polling, prefetching, once props, flash data.
- When using deferred props, add an empty state with a pulsing or animated skeleton.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

## Database

- Always use proper Eloquent relationship methods with return type hints. Prefer relationship methods over raw queries or manual joins.
- Use Eloquent models and relationships before suggesting raw database queries.
- Avoid `DB::`; prefer `Model::query()`. Generate code that leverages Laravel's ORM capabilities rather than bypassing them.
- Generate code that prevents N+1 query problems by using eager loading.
- Use Laravel's query builder for very complex database operations.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

### APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## Controllers & Validation

- Always create Form Request classes for validation rather than inline validation in controllers. Include both validation rules and custom error messages.
- Check sibling Form Requests to see if the application uses array or string based validation rules.

## Authentication & Authorization

- Use Laravel's built-in authentication and authorization features (gates, policies, Sanctum, etc.).

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Queues

- Use queued jobs for time-consuming operations with the `ShouldQueue` interface.

## Configuration

- Use environment variables only in configuration files - never use the `env()` function directly outside of config files. Always use `config('app.name')`, not `env('APP_NAME')`.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

## Vite Error

- If you receive an "Illuminate\Foundation\ViteException: Unable to locate file in Vite manifest" error, you can run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

=== laravel/v12 rules ===

# Laravel 12

- CRITICAL: ALWAYS use `search-docs` tool for version-specific Laravel documentation and updated code examples.
- Since Laravel 11, Laravel has a new streamlined file structure which this project uses.

## Laravel 12 Structure

- In Laravel 12, middleware are no longer registered in `app/Http/Kernel.php`.
- Middleware are configured declaratively in `bootstrap/app.php` using `Application::configure()->withMiddleware()`.
- `bootstrap/app.php` is the file to register middleware, exceptions, and routing files.
- `bootstrap/providers.php` contains application specific service providers.
- The `app\Console\Kernel.php` file no longer exists; use `bootstrap/app.php` or `routes/console.php` for console configuration.
- Console commands in `app/Console/Commands/` are automatically available and do not require manual registration.

## Database

- When modifying a column, the migration must include all of the attributes that were previously defined on the column. Otherwise, they will be dropped and lost.
- Laravel 12 allows limiting eagerly loaded records natively, without external packages: `$query->latest()->limit(10);`.

### Models

- Casts can and likely should be set in a `casts()` method on a model rather than the `$casts` property. Follow existing conventions from other models.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

## Pest

- This project uses Pest for testing. Create tests: `php artisan make:test --pest {name}`.
- Run tests: `php artisan test --compact` or filter: `php artisan test --compact --filter=testName`.
- Do NOT delete tests without approval.
- CRITICAL: ALWAYS use `search-docs` tool for version-specific Pest documentation and updated code examples.
- IMPORTANT: Activate `pest-testing` every time you're working with a Pest or testing-related task.

=== inertia-vue/core rules ===

# Inertia + Vue

Vue components must have a single root element.
- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

=== tailwindcss/core rules ===

# Tailwind CSS

- Always use existing Tailwind conventions; check project patterns before adding new ones.
- IMPORTANT: Always use `search-docs` tool for version-specific Tailwind CSS documentation and updated code examples. Never rely on training data.
- IMPORTANT: Activate `tailwindcss-development` every time you're working with a Tailwind CSS or styling-related task.

</laravel-boost-guidelines>
