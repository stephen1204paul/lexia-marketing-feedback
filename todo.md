# Lexia Marketing Feedback - TODO

## Completed

- [x] Asset Management (full CRUD with image, URL, PDF upload)
- [x] Test Management (CRUD, lifecycle: draft → active → paused → completed)
- [x] Real User Eye Tracking (WebGazer.js with calibration, error handling, timeout, fallback)
- [x] Mouse/Click/Scroll Tracking (batched uploads, normalized coordinates)
- [x] 9-Point Calibration Flow (with loading state and error recovery)
- [x] Heatmap Generation & Visualization (mouse movement, clicks, eye gaze, fixations)
- [x] Fixation Analysis (`php artisan gaze:process` with dispersion-threshold algorithm)
- [x] URL Screenshots (Browsershot/Puppeteer with job queue)
- [x] Tester Portal (public share links, session management, completion flow)
- [x] Scanpath Overlay (SVG visualization of fixation sequences)
- [x] AI-Powered Analysis (Anthropic Claude API with vision, queued jobs, AnalysisResults component with score/categories/severity)
- [x] Multi-Provider AI Models (Anthropic direct + OpenRouter, config-driven model list, per-team default)
- [x] Model Evaluation (multi-model comparison UI, side-by-side results, thumbs up/down rating)
- [x] Malaysian Market Cultural Analysis (built into AI analysis prompt — cultural category covers WhatsApp, FPX, Touch 'n Go, GrabPay, bilingual, trust signals)
- [x] Dashboard (stats cards, recent assets/tests, quick actions, team-scoped)
- [x] Session Replay Player (gaze + mouse cursor overlay, fixation scanpath, timeline scrubber, speed controls, layer toggles)
- [x] AI vs Real Comparison View (side-by-side heatmap + AI feedback, summary metrics, category-grouped findings)
- [x] DRY Refactoring — Frontend composables (useFormatters, useTrackingUtils, StatusBadge) + Backend (Asset URL accessors, HeatmapService grid normalization, Team AI model validation rule)
- [x] Notification System (AnalysisCompleted, TestSessionCompleted, TestTargetReached + NotificationBell dropdown)
- [x] Smart Dashboard Prompts (unanalyzed assets, low-score CTAs, heatmap generation prompts)
- [x] Auto-Analyze on Upload (team setting toggle, chains after screenshot for URL assets)
- [x] Score Trend Charts (SVG sparklines on Dashboard + Asset Show)
- [x] Heatmap Insights Engine (quadrant analysis, hotspot detection, concentration via Gini coefficient)
- [x] Asset Portfolio View (team-wide table with score trajectories)
- [x] Improvement Tracking (parent_asset_id FK, before/after score comparison, upload revision flow)
- [x] Improvement Suggestions Engine (heatmap + goal metrics + AI feedback → 3-7 prioritized, data-backed suggestions, cached on analysis)
- [x] AI Image Generation (Gemini via OpenRouter, full redesign + edit region modes, preview-then-promote to revision asset)

---

## TODO

All features complete!

## Completed (Low Priority)

- [x] **PDF Viewer** — PDF.js viewer component with multi-page navigation in tester sessions and asset preview
- [x] **Scroll Depth Visualization** — Dedicated vertical gradient bar with fold line, dropoff indicator, and avg depth stats
- [x] **Test Analytics Summary** — Auto-generated insights wired into Test Show, analytics summary card with top attention areas, ignored regions, scroll depth + print export

---

## Bugs Fixed (2026-03-17)

- Fixed: Eye tracking init had no error handling — page stuck on failure
- Fixed: No loading/error UI during WebGazer initialization
- Fixed: Internal batch timers in composables discarded events before upload
- Fixed: WebGazer `begin()` could hang forever (added 15s timeout)
- Fixed: Confidence always 0 (WebGazer doesn't provide confidence; now derived from eye features)
- Fixed: Missing `eye_fixations` migration not run
- Fixed: "Recording in progress..." showed before tracking actually started
- Fixed: No interval cleanup on component unmount
