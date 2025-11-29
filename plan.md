# Marketing Asset Feedback Platform with Heatmapping

## Project Overview

A platform where users upload marketing assets (landing pages, ads, emails, banners) and receive feedback through **two complementary systems**:

1. **Real User Testing** - Actual eye-tracking (via webcam) and mouse tracking from real testers
2. **AI-Powered Analysis** - Predictive attention analysis and conversion optimization feedback

The core USP is combining **real behavioral data** with **AI insights** - users get both quantitative heatmaps from actual human testers AND qualitative AI recommendations for improvement.

### Product Positioning

```
┌─────────────────────────────────────────────────────────────────┐
│                    ASSET FEEDBACK PLATFORM                       │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  ┌──────────────────────┐     ┌──────────────────────┐          │
│  │   REAL USER DATA     │     │    AI ANALYSIS       │          │
│  │   ─────────────      │     │    ───────────       │          │
│  │                      │     │                      │          │
│  │  • Webcam eye track  │     │  • Instant predict   │          │
│  │  • Mouse movements   │  +  │  • GPT-4 Vision      │          │
│  │  • Click heatmaps    │     │  • Conversion intel  │          │
│  │  • Scroll depth      │     │  • Recommendations   │          │
│  │  • Session replay    │     │  • Cultural fit      │          │
│  │                      │     │                      │          │
│  │  [Takes time]        │     │  [Instant]           │          │
│  │  [High accuracy]     │     │  [Good accuracy]     │          │
│  └──────────────────────┘     └──────────────────────┘          │
│                     │                   │                        │
│                     └─────────┬─────────┘                        │
│                               ▼                                  │
│                    ┌──────────────────────┐                      │
│                    │   COMBINED REPORT    │                      │
│                    │   • Real heatmaps    │                      │
│                    │   • AI predictions   │                      │
│                    │   • Comparison view  │                      │
│                    │   • Actionable fixes │                      │
│                    └──────────────────────┘                      │
│                                                                  │
└─────────────────────────────────────────────────────────────────┘
```

### User Journey Options

**Option 1: AI-Only (Fast)**
Upload → Instant AI heatmap prediction → AI recommendations → Done (2 minutes)

**Option 2: Real Testing (Thorough)**  
Upload → Share test link → Collect tester sessions → Real heatmaps → AI analysis of real data → Done (hours-days)

**Option 3: Combined (Recommended)**
Upload → Instant AI preview → Collect real data → Compare AI vs Real → Enhanced recommendations

---

## Tech Stack Recommendation

### Recommended: VILT Stack (Your Comfort Zone)
Since you're comfortable with VILT, stick with it. It's well-suited for this application.

| Layer | Technology | Purpose |
|-------|------------|---------|
| **V** | Vue 3 + Composition API | Frontend SPA |
| **I** | Inertia.js | SPA-like experience without API complexity |
| **L** | Laravel 12+ | Backend, API, queues, file handling |
| **T** | Tailwind CSS | Rapid UI development |

### Additional Stack Components

```
Frontend Enhancements:
├── Konva.js or Fabric.js      # Canvas rendering for heatmap overlays
├── html2canvas                 # Screenshot generation from URLs
├── Pinia                       # State management
├── Vue Query (TanStack)        # Server state + caching
├── WebGazer.js                 # Webcam-based eye tracking (open source)
└── heatmap.js                  # Heatmap visualization library

Real User Tracking:
├── WebGazer.js                 # Webcam eye-tracking in browser
├── Custom mouse tracker        # Mouse movement, clicks, scroll depth
├── Session recording           # Full session replay capability
└── WebRTC (optional)           # Higher quality webcam feed

Backend Services:
├── Laravel Queues (Redis)      # Async processing for AI analysis
├── Laravel Sanctum             # API authentication
├── Spatie Media Library        # Asset management
├── Laravel Horizon             # Queue monitoring
└── TimescaleDB or ClickHouse   # Time-series data for tracking events (optional)

AI/ML Layer:
├── OpenAI GPT-4 Vision         # Marketing copy & design feedback
├── Anthropic Claude            # Alternative for analysis
└── Custom ML Model (optional)  # Enhanced eye-tracking prediction

Infrastructure:
├── MySQL 8 / PostgreSQL        # Primary database
├── Redis                       # Queues, caching, sessions
├── MinIO or S3                 # Asset storage
└── Pusher / Soketi             # Real-time updates
```

### Alternative Stack (If Scaling is Priority)
If you anticipate heavy concurrent processing, consider:
- **Next.js 14** (React) - Better for heavy canvas work
- **tRPC** - Type-safe API calls
- **Prisma** - Database ORM
- **Bull MQ** - Job queues

*Recommendation: Start with VILT. Migrate specific services if needed.*

---

## Core Features (MVP)

### Phase 1: Foundation (Weeks 1-4)

#### 1.1 User Management
```
- Registration/Login (email + social auth)
- Workspace/Team support
- Credit-based or subscription billing
- User roles (admin, member, viewer)
```

#### 1.2 Asset Upload System
```
Supported Asset Types:
├── Image uploads (PNG, JPG, WebP)
├── URL screenshots (landing pages)
├── PDF uploads (brochures, presentations)
├── HTML file uploads
└── Figma/design tool embeds (future)

Upload Flow:
1. User uploads asset or enters URL
2. System generates preview/screenshot
3. Asset stored in S3/MinIO
4. Metadata extracted and indexed
5. Queued for AI analysis
```

#### 1.3 Basic Dashboard
```
- Asset library view (grid/list)
- Upload interface with drag-drop
- Basic asset details view
- Analysis status indicators
```

### Phase 2: Real User Tracking Engine (Weeks 5-10)

This is the core USP - capturing real human behavior data.

#### 2.1 Webcam-Based Eye Tracking

**Technology: WebGazer.js** (open source, browser-based)
```
How It Works:
1. User grants webcam permission
2. Brief calibration process (9-point or 5-point)
3. ML model tracks eye gaze in real-time
4. Coordinates streamed to backend
5. Aggregated into heatmap data

Calibration Flow:
┌─────────────────────────────────────┐
│  ●                    ●             │
│       Click each dot while         │
│       looking directly at it        │
│  ●           ●           ●         │
│                                     │
│  ●                    ●             │
└─────────────────────────────────────┘

Data Captured:
├── Gaze coordinates (x, y) at ~30fps
├── Fixation points (where eyes rest)
├── Saccades (eye movement paths)
├── Time spent per area
└── Pupil dilation (if supported)
```

**Alternative: Paid Eye-Tracking APIs**
```
If higher accuracy needed:
├── Tobii Pro (hardware + SDK)
├── GazeRecorder API
├── RealEye.io API
├── Sticky by Tobii
└── EyeQuant (AI-based, no webcam)

Trade-offs:
- WebGazer: Free, ~100-200px accuracy, requires calibration
- Paid APIs: $$$, ~50px accuracy, better UX
```

#### 2.2 Mouse & Interaction Tracking

**Comprehensive Mouse Tracking**
```javascript
// Data points to capture
Mouse Events:
├── mousemove        # Position over time
├── click            # Click locations
├── scroll           # Scroll depth & speed
├── hover duration   # Time spent hovering
└── rage clicks      # Frustration indicator

Touch Events (mobile):
├── touchstart/end   # Tap locations
├── touchmove        # Swipe patterns
└── pinch/zoom       # Zoom behavior

Data Structure per Event:
{
  "type": "mousemove",
  "x": 450,
  "y": 320,
  "timestamp": 1699234567890,
  "viewport": {"width": 1920, "height": 1080},
  "element": "cta-button",  // Element under cursor
  "session_id": "abc123"
}
```

**Scroll Depth Tracking**
```
Metrics:
├── Max scroll depth (%)
├── Scroll velocity
├── Scroll direction changes
├── Time at each depth quartile
└── Fold visibility duration
```

#### 2.3 Testing Session Architecture

**Two Testing Models:**

**Model A: Self-Testing (Asset owner tests themselves)**
```
Flow:
1. Upload asset
2. Enable tracking
3. View asset naturally
4. Stop recording
5. View own heatmap

Use Case: Quick self-review, debugging
Limitation: Bias - owner knows what to look for
```

**Model B: Tester Panel (Real external testers)**
```
Flow:
1. Upload asset + create test
2. Define tester criteria (optional)
3. Share test link OR use tester pool
4. Testers complete session with tracking
5. Aggregate data from multiple testers
6. Generate combined heatmap

Tester Sources:
├── Shareable link (send to your audience)
├── Built-in tester marketplace (future)
├── Integration with UserTesting, Respondent.io
└── Embedded widget for live sites
```

**Model C: Live Site Tracking (Hotjar-style)**
```
For tracking on actual live websites/landing pages:

Installation:
1. User adds JavaScript snippet to their site
2. Snippet loads tracking SDK asynchronously
3. Tracking activates based on rules (all visitors, sample %, specific pages)

<!-- Embed code example -->
<script>
  (function(w,d,s,t,k){
    w[t]=w[t]||[];
    var f=d.getElementsByTagName(s)[0],
        j=d.createElement(s);
    j.async=true;
    j.src='https://cdn.yourplatform.com/tracker.js';
    j.setAttribute('data-key',k);
    f.parentNode.insertBefore(j,f);
  })(window,document,'script','_afp','YOUR_PROJECT_KEY');
</script>

Features:
├── Mouse movement tracking (all visitors)
├── Click tracking
├── Scroll depth
├── Session recording (sample %)
├── Eye tracking (opt-in popup for subset of users)
├── Page-specific heatmaps
├── Traffic source segmentation
└── Real-time dashboard

Eye Tracking Opt-in Flow:
┌────────────────────────────────────────────┐
│  "Help us improve this page!"              │
│                                            │
│  We'd like to use your webcam to see       │
│  where you look (30 seconds only).         │
│                                            │
│  [Enable Eye Tracking]  [No Thanks]        │
│                                            │
│  Your camera is only used locally.         │
│  No video is recorded or stored.           │
└────────────────────────────────────────────┘

Privacy Considerations:
├── GDPR consent banner integration
├── No PII captured (anonymous sessions)
├── Eye tracking video never leaves browser
├── Only coordinate data sent to server
├── Clear opt-out mechanism
└── Data retention policies
```

#### 2.4 Tester Experience Flow

```
Tester Journey:
┌──────────────────────────────────────────────────┐
│ 1. LANDING                                       │
│    "You've been invited to review a design"      │
│    [Start Test]                                  │
├──────────────────────────────────────────────────┤
│ 2. PERMISSIONS                                   │
│    "Enable webcam for eye tracking"              │
│    [Allow Camera] [Skip - Mouse Only]            │
├──────────────────────────────────────────────────┤
│ 3. CALIBRATION (if eye tracking)                 │
│    9-point calibration screen                    │
│    ~30 seconds                                   │
├──────────────────────────────────────────────────┤
│ 4. INSTRUCTIONS                                  │
│    "Look at this landing page naturally"         │
│    "We'll record where you look for 30 seconds"  │
│    [Begin]                                       │
├──────────────────────────────────────────────────┤
│ 5. VIEWING SESSION                               │
│    Asset displayed full-screen                   │
│    Timer visible (optional)                      │
│    Eye + mouse tracking active                   │
├──────────────────────────────────────────────────┤
│ 6. POST-TEST SURVEY (optional)                   │
│    "What stood out to you?"                      │
│    "Would you click the CTA?"                    │
│    "Rate the design 1-5"                         │
├──────────────────────────────────────────────────┤
│ 7. THANK YOU                                     │
│    "Thanks! Your feedback helps."                │
│    [Optional incentive/reward]                   │
└──────────────────────────────────────────────────┘
```

#### 2.5 Data Aggregation & Heatmap Generation

```
Aggregation Pipeline:
1. Collect raw events from all testers
2. Normalize coordinates to asset dimensions
3. Apply Gaussian blur for smoothing
4. Calculate intensity based on:
   - Dwell time (longer = hotter)
   - Fixation count
   - Number of testers
5. Generate heatmap layers

Heatmap Types Generated:
├── Eye Gaze Heatmap       # Where people looked
├── Fixation Map           # Where eyes rested (not just passed)
├── Mouse Movement Heatmap # Cursor paths
├── Click Map              # Where people clicked
├── Scroll Map             # How far people scrolled
└── Attention Sequence     # Order of viewing (1st, 2nd, 3rd...)
```

#### 2.6 Session Replay

```
Full Session Recording:
├── Eye gaze overlay on asset
├── Mouse cursor replay
├── Scroll position over time
├── Click indicators
└── Playback controls (speed, pause, scrub)

Use Cases:
- Watch individual tester sessions
- Identify confusion patterns
- Find unexpected behaviors
- Quality check tester engagement
```

### Phase 3: AI Analysis Layer (Weeks 11-14)

AI complements real data with predictive insights and recommendations.

#### 3.1 AI-Predicted Heatmaps (Before Real Data)

Provide instant predictions before real testers complete sessions:
```
Use Case:
- User uploads asset
- Immediately see AI-predicted attention zones
- Compare with real data once testers complete
- Validate AI accuracy over time

Implementation:
- GPT-4 Vision analyzes uploaded image
- Returns predicted attention coordinates
- Display as "AI Prediction" layer
- Show accuracy score vs real data
```

#### 3.2 AI Analysis of Real Heatmap Data

Once real data is collected, AI interprets the patterns:
```
AI Insights from Real Data:
├── "Users spent 3x more time on the image than the headline"
├── "CTA received only 12% of attention - below average"
├── "F-pattern detected, but users skip the middle section"
├── "High scroll abandonment at 40% - content issue likely"
└── "Mouse hover on pricing but no clicks - hesitation signal"
```

#### 3.3 Conversion Intelligence Analysis
Leverage your existing conversion intelligence framework:

```
Analysis Categories:
├── Technical Performance
│   ├── Visual hierarchy score
│   ├── Readability analysis
│   ├── Mobile responsiveness prediction
│   └── Load time impact estimation
│
├── Behavioral Flow
│   ├── Eye flow analysis (F/Z pattern)
│   ├── CTA visibility score
│   ├── Distraction elements identified
│   └── Cognitive load assessment
│
├── Psychology & Persuasion
│   ├── Cialdini principles check
│   ├── Trust signals analysis
│   ├── Urgency/scarcity usage
│   └── Social proof placement
│
└── Cultural Fit (for Malaysian market focus)
    ├── WhatsApp/contact visibility
    ├── Trust signal presence
    ├── Local payment methods shown
    └── Relationship-building elements
```

#### 3.2 Feedback Report Generation
```
Report Sections:
1. Overall Score (0-100)
2. Heatmap Visualizations
3. Top 3 Issues (with visual markers)
4. Element-by-element breakdown
5. Competitor comparison (if provided)
6. Actionable recommendations
7. Before/after mockup suggestions

Output Formats:
├── Interactive web report
├── PDF export
├── Shareable link
└── White-label report (agency feature)
```

#### 3.3 AI Recommendations Engine
```
Recommendation Types:
├── Quick Wins
│   └── "Move CTA above the fold"
│   └── "Increase headline font size by 20%"
│
├── Design Improvements
│   └── "Add whitespace around CTA"
│   └── "Use contrasting color for button"
│
├── Copy Suggestions
│   └── "Headline lacks urgency, try: [suggestion]"
│   └── "Add social proof near pricing"
│
└── A/B Test Ideas
    └── "Test headline A vs B"
    └── "Try button color variation"
```

### Phase 4: Collaboration & Workflow (Weeks 13-16)

#### 4.1 Comments & Annotations
```
- Point-and-click annotations on assets
- Threaded comments
- @mentions for team members
- Resolution status tracking
- Version history comparison
```

#### 4.2 Approval Workflow
```
Workflow States:
Draft → In Review → Changes Requested → Approved → Archived

Features:
- Custom approval chains
- Email notifications
- Slack integration
- Deadline tracking
```

#### 4.3 Client Portal
```
- Shareable review links (no login required)
- Client feedback collection
- Approval via link
- White-label branding option
```

---

## Database Schema (Core Tables)

```sql
-- Users & Teams
users
├── id, name, email, password
├── avatar, settings (JSON)
└── created_at, updated_at

teams
├── id, name, slug
├── owner_id → users
├── settings (JSON)
└── plan_id → plans

team_user (pivot)
├── team_id, user_id, role

-- Assets
assets
├── id, team_id, user_id
├── name, type (image|url|pdf|html)
├── original_url (for screenshots)
├── file_path, thumbnail_path
├── metadata (JSON: dimensions, file_size)
├── status (pending|processing|analyzed|failed)
└── created_at, updated_at

asset_versions
├── id, asset_id
├── version_number
├── file_path, thumbnail_path
├── created_at

-- Testing Sessions
tests
├── id, asset_id, team_id
├── name, description
├── status (draft|active|paused|completed)
├── settings (JSON: duration, eye_tracking_required, survey_questions)
├── target_testers (int)
├── share_token (unique, for shareable links)
├── expires_at
└── created_at, updated_at

test_sessions
├── id, test_id
├── tester_id (nullable - for anonymous testers)
├── tester_token (for anonymous identification)
├── status (started|calibrating|recording|completed|abandoned)
├── device_info (JSON: browser, screen_size, device_type)
├── calibration_accuracy (float, 0-1)
├── started_at, completed_at
├── duration_ms
└── metadata (JSON)

-- Tracking Data (High Volume - consider TimescaleDB)
eye_tracking_events
├── id, session_id
├── x, y (float - normalized 0-1)
├── timestamp_ms (relative to session start)
├── fixation (boolean)
├── pupil_size (nullable)
└── confidence (float, 0-1)

mouse_events
├── id, session_id
├── event_type (move|click|scroll|hover)
├── x, y (float - normalized 0-1)
├── timestamp_ms
├── element_selector (nullable)
├── scroll_depth (nullable, for scroll events)
└── metadata (JSON)

-- Aggregated Heatmap Data
heatmap_data
├── id, test_id
├── type (eye_gaze|fixation|mouse_move|click|scroll)
├── data_points (JSON array of {x, y, intensity})
├── session_count (how many sessions contributed)
├── generated_at
└── metadata (JSON)

-- Analysis Results
analyses
├── id, asset_id, test_id (nullable)
├── type (ai_prediction|real_data|combined)
├── status (queued|processing|complete|failed)
├── results (JSON)
├── processing_time_ms
└── created_at

feedback_items
├── id, analysis_id
├── category (technical|behavioral|psychology|cultural)
├── severity (critical|warning|suggestion)
├── title, description
├── source (ai|real_data|combined)
├── element_selector (CSS selector if applicable)
├── coordinates (JSON: x, y, width, height)
├── supporting_data (JSON: metrics from real data)
├── recommendation
├── score_impact
└── order

-- Tester Management (for marketplace feature)
testers
├── id, user_id (nullable for external)
├── email, name
├── demographics (JSON: age_range, location, profession)
├── device_types (JSON array)
├── completed_tests (int)
├── avg_quality_score (float)
├── earnings (decimal)
└── created_at

-- Post-Test Surveys
survey_responses
├── id, session_id
├── question_id
├── response (text or JSON for structured)
├── created_at

-- Collaboration
comments
├── id, asset_id, user_id
├── parent_id (for threads)
├── content
├── coordinates (JSON: x, y for annotations)
├── resolved_at
└── created_at

-- Billing
plans
├── id, name, slug
├── price_monthly, price_yearly
├── credits_monthly
├── testers_included (int, for marketplace access)
├── features (JSON)

subscriptions
├── id, team_id, plan_id
├── status, current_period_end
├── stripe_subscription_id

credit_transactions
├── id, team_id
├── amount (+/-)
├── type (subscription|topup|usage|tester_payout)
├── description
└── created_at
```

---

## API Endpoints Structure

```
Authentication:
POST   /auth/register
POST   /auth/login
POST   /auth/logout
POST   /auth/forgot-password
POST   /auth/reset-password
GET    /auth/user

Teams:
GET    /teams
POST   /teams
GET    /teams/{team}
PUT    /teams/{team}
DELETE /teams/{team}
POST   /teams/{team}/invite
DELETE /teams/{team}/members/{user}

Assets:
GET    /assets
POST   /assets
GET    /assets/{asset}
PUT    /assets/{asset}
DELETE /assets/{asset}
POST   /assets/{asset}/analyze      # Trigger AI analysis
GET    /assets/{asset}/versions
POST   /assets/from-url

Tests (User Tracking Sessions):
GET    /assets/{asset}/tests
POST   /assets/{asset}/tests                    # Create new test
GET    /tests/{test}
PUT    /tests/{test}
DELETE /tests/{test}
POST   /tests/{test}/start                      # Activate test
POST   /tests/{test}/pause
POST   /tests/{test}/complete
GET    /tests/{test}/sessions                   # List all tester sessions
GET    /tests/{test}/heatmaps                   # Get aggregated heatmaps
GET    /tests/{test}/analytics                  # Summary stats

Tester-Facing (Public, token-based):
GET    /t/{share_token}                         # Load test for tester
POST   /t/{share_token}/session                 # Start new session
POST   /t/{share_token}/session/calibrate       # Save calibration data
POST   /t/{share_token}/session/events          # Batch upload tracking events
POST   /t/{share_token}/session/complete        # Mark session complete
POST   /t/{share_token}/session/survey          # Submit survey responses

Session Replay:
GET    /sessions/{session}                      # Get session metadata
GET    /sessions/{session}/events               # Get all events for replay
GET    /sessions/{session}/replay               # Processed replay data

Analysis:
GET    /assets/{asset}/analysis
GET    /tests/{test}/analysis                   # Analysis with real data
POST   /assets/{asset}/analyze                  # AI-only analysis
POST   /tests/{test}/analyze                    # Combined AI + real data
GET    /assets/{asset}/feedback
GET    /tests/{test}/feedback

Heatmaps:
GET    /tests/{test}/heatmaps/{type}           # eye_gaze|click|scroll|mouse
GET    /assets/{asset}/heatmaps/predicted      # AI predicted heatmap
GET    /tests/{test}/heatmaps/comparison       # Real vs AI predicted

Comments:
GET    /assets/{asset}/comments
POST   /assets/{asset}/comments
PUT    /comments/{comment}
DELETE /comments/{comment}
POST   /comments/{comment}/resolve

Sharing:
POST   /assets/{asset}/share
GET    /share/{token}
POST   /share/{token}/feedback

Tester Marketplace (Future):
GET    /testers                                 # Browse available testers
POST   /tests/{test}/recruit                    # Request testers from pool
GET    /testers/earnings                        # For testers: view earnings
POST   /testers/withdraw                        # Request payout

Billing:
GET    /billing/plans
POST   /billing/subscribe
POST   /billing/cancel
GET    /billing/invoices
POST   /billing/credits/topup
```

---

## File Structure (Laravel + Vue)

```
project-root/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AssetController.php
│   │   │   ├── TestController.php           # Test management
│   │   │   ├── SessionController.php        # Tester sessions
│   │   │   ├── TrackingController.php       # Event ingestion
│   │   │   ├── HeatmapController.php
│   │   │   ├── AnalysisController.php
│   │   │   ├── TesterPortalController.php   # Public tester routes
│   │   │   ├── CommentController.php
│   │   │   └── BillingController.php
│   │   ├── Requests/
│   │   └── Resources/
│   ├── Models/
│   │   ├── User.php
│   │   ├── Team.php
│   │   ├── Asset.php
│   │   ├── Test.php
│   │   ├── TestSession.php
│   │   ├── EyeTrackingEvent.php
│   │   ├── MouseEvent.php
│   │   ├── HeatmapData.php
│   │   ├── Analysis.php
│   │   ├── FeedbackItem.php
│   │   ├── SurveyResponse.php
│   │   └── Comment.php
│   ├── Services/
│   │   ├── AssetService.php
│   │   ├── ScreenshotService.php
│   │   ├── TestService.php
│   │   ├── TrackingIngestionService.php     # High-volume event handling
│   │   ├── HeatmapGeneratorService.php      # Aggregate events → heatmap
│   │   ├── SessionReplayService.php
│   │   ├── AIAnalysisService.php
│   │   ├── CalibrationService.php           # WebGazer calibration
│   │   └── ReportGeneratorService.php
│   ├── Jobs/
│   │   ├── ProcessAssetUpload.php
│   │   ├── GenerateScreenshot.php
│   │   ├── ProcessTrackingBatch.php         # Batch process events
│   │   ├── GenerateHeatmaps.php
│   │   ├── RunAIAnalysis.php
│   │   └── GenerateCombinedReport.php
│   └── Events/
│       ├── AssetUploaded.php
│       ├── TestSessionCompleted.php
│       ├── HeatmapGenerated.php
│       └── AnalysisComplete.php
│
├── resources/
│   ├── js/
│   │   ├── app.js
│   │   ├── tester-app.js                    # Separate bundle for testers
│   │   ├── Pages/
│   │   │   ├── Dashboard.vue
│   │   │   ├── Assets/
│   │   │   │   ├── Index.vue
│   │   │   │   ├── Show.vue
│   │   │   │   └── Upload.vue
│   │   │   ├── Tests/
│   │   │   │   ├── Index.vue
│   │   │   │   ├── Create.vue
│   │   │   │   ├── Show.vue                 # View test results
│   │   │   │   └── Sessions.vue             # List tester sessions
│   │   │   ├── Analysis/
│   │   │   │   ├── Heatmap.vue
│   │   │   │   ├── Comparison.vue           # AI vs Real comparison
│   │   │   │   ├── SessionReplay.vue
│   │   │   │   └── Report.vue
│   │   │   ├── Tester/                      # Public tester pages
│   │   │   │   ├── Landing.vue              # Test intro
│   │   │   │   ├── Permissions.vue          # Camera permission
│   │   │   │   ├── Calibration.vue          # Eye tracking calibration
│   │   │   │   ├── Session.vue              # Active tracking session
│   │   │   │   ├── Survey.vue               # Post-test survey
│   │   │   │   └── Complete.vue             # Thank you page
│   │   │   └── Settings/
│   │   ├── Components/
│   │   │   ├── Tracking/
│   │   │   │   ├── EyeTracker.vue           # WebGazer wrapper
│   │   │   │   ├── MouseTracker.vue         # Mouse event capture
│   │   │   │   ├── CalibrationScreen.vue    # 9-point calibration
│   │   │   │   ├── TrackingOverlay.vue      # Visual feedback during tracking
│   │   │   │   └── PermissionRequest.vue    # Camera permission UI
│   │   │   ├── Heatmap/
│   │   │   │   ├── HeatmapCanvas.vue
│   │   │   │   ├── HeatmapControls.vue
│   │   │   │   ├── HeatmapLegend.vue
│   │   │   │   ├── HeatmapComparison.vue    # Side-by-side AI vs Real
│   │   │   │   └── HeatmapExport.vue
│   │   │   ├── Replay/
│   │   │   │   ├── SessionPlayer.vue        # Full session replay
│   │   │   │   ├── GazeCursor.vue           # Eye gaze indicator
│   │   │   │   ├── MouseCursor.vue          # Mouse replay cursor
│   │   │   │   └── TimelineControls.vue     # Playback controls
│   │   │   ├── Asset/
│   │   │   │   ├── AssetCard.vue
│   │   │   │   ├── AssetUploader.vue
│   │   │   │   └── AssetPreview.vue
│   │   │   ├── Feedback/
│   │   │   │   ├── FeedbackList.vue
│   │   │   │   ├── FeedbackItem.vue
│   │   │   │   └── ScoreCard.vue
│   │   │   └── Common/
│   │   ├── Composables/
│   │   │   ├── useEyeTracking.js            # WebGazer integration
│   │   │   ├── useMouseTracking.js          # Mouse event collection
│   │   │   ├── useCalibration.js            # Calibration flow
│   │   │   ├── useTrackingUpload.js         # Batch event upload
│   │   │   ├── useHeatmap.js
│   │   │   ├── useSessionReplay.js
│   │   │   ├── useAnalysis.js
│   │   │   └── useAssets.js
│   │   └── Stores/
│   │       ├── assets.js
│   │       ├── tracking.js                  # Active tracking state
│   │       └── session.js
│   └── css/
│       └── app.css
│
├── database/
│   ├── migrations/
│   └── seeders/
│
├── routes/
│   ├── web.php
│   └── tester.php                           # Public tester routes
│
└── config/
    ├── services.php
    ├── tracking.php                         # Tracking settings
    └── heatmap.php
```

---

## Implementation Priorities

### Sprint 1 (Weeks 1-2): Foundation
```
□ Laravel project setup with Jetstream/Breeze (teams)
□ Database migrations for core tables (users, teams, assets)
□ Basic authentication + team management
□ S3/MinIO storage configuration
□ Asset upload (images only) with Spatie Media Library
□ Basic asset gallery view
```

### Sprint 2 (Weeks 3-4): Screenshot & Test Setup
```
□ URL screenshot service (Browsershot or API)
□ Thumbnail generation
□ Queue setup with Horizon
□ Test model and CRUD operations
□ Shareable test link generation
□ Basic test management UI
```

### Sprint 3 (Weeks 5-6): Mouse Tracking MVP
```
□ Mouse tracking composable (useMouseTracking.js)
□ Event capture (move, click, scroll)
□ Batch event upload to backend
□ Event storage and processing
□ Basic mouse heatmap generation
□ Simple heatmap visualization
```

### Sprint 4 (Weeks 7-8): Eye Tracking Integration
```
□ WebGazer.js integration
□ Calibration screen component
□ Camera permission flow
□ Eye tracking data capture
□ Calibration accuracy scoring
□ Eye gaze heatmap generation
```

### Sprint 5 (Weeks 9-10): Tester Experience
```
□ Complete tester flow (landing → complete)
□ Instructions and consent screens
□ Session management
□ Post-test survey
□ Multiple tester sessions per test
□ Aggregate heatmap from multiple testers
```

### Sprint 6 (Weeks 11-12): Session Replay
```
□ Event storage optimization
□ Session replay player
□ Gaze cursor visualization
□ Mouse cursor replay
□ Timeline and playback controls
□ Session quality indicators
```

### Sprint 7 (Weeks 13-14): AI Analysis
```
□ GPT-4 Vision integration
□ AI-predicted heatmaps
□ Conversion intelligence analysis
□ Real vs AI comparison view
□ Combined insights generation
□ Feedback items extraction
```

### Sprint 8 (Weeks 15-16): Reports & Visualization
```
□ Full report generation
□ Multiple heatmap type toggles
□ PDF export
□ Shareable report links
□ Heatmap overlay controls
□ Export with annotations
```

### Sprint 9 (Weeks 17-18): Collaboration & Polish
```
□ Comment system with annotations
□ Team notifications
□ Activity feed
□ Approval workflow
□ Client portal view
```

### Sprint 10 (Weeks 19-20): Launch Prep
```
□ Billing integration (Stripe)
□ Credit/usage tracking
□ Onboarding flow
□ Documentation
□ Performance optimization
□ Security audit
□ Beta testing
```

---

## AI Prompts Library

### Attention Analysis Prompt
```
Analyze this marketing asset image and predict where users will look.

Return a JSON object with:
1. attention_zones: Array of {x, y, intensity (0-1), element_description}
   - Coordinates are percentages (0-100) of image dimensions
   - Include top 10 attention points
2. scan_path: Array of [x, y] showing likely eye movement order
3. first_fixation: {x, y, element} - where eyes land first
4. f_pattern_score: 0-100 how well it follows F-pattern
5. visual_hierarchy_score: 0-100

Consider: Headlines, faces, CTAs, contrasting colors, motion implied, 
isolated elements, and the natural reading pattern (left-to-right, top-to-bottom).
```

### Conversion Feedback Prompt
```
Analyze this marketing asset for conversion optimization.

Evaluate these categories and provide specific feedback:

1. Visual Hierarchy (score 0-100)
   - Is the main message immediately clear?
   - Does the CTA stand out?
   
2. Cognitive Load (score 0-100)
   - How much mental effort to understand?
   - Are there distracting elements?

3. Trust Signals (score 0-100)
   - Social proof presence
   - Authority indicators
   - Contact information visibility

4. Psychology Principles (score 0-100)
   - Urgency/scarcity
   - Social proof
   - Authority
   - Reciprocity
   - Commitment/consistency

5. Cultural Fit for [Malaysian/specified] market (score 0-100)
   - Local trust signals
   - Communication style
   - Contact preferences

For each issue found, provide:
- severity: critical|warning|suggestion
- title: Short description
- description: Detailed explanation
- coordinates: {x, y, width, height} as percentages
- recommendation: Specific fix

Return as structured JSON.
```

---

## Key Technical Challenges & Solutions

### Challenge 1: Eye Tracking Accuracy (WebGazer)
```
Problem: Webcam-based eye tracking has ~100-200px accuracy

Solutions:
1. Robust calibration flow with quality checks
2. Recalibration prompt if accuracy degrades
3. Larger heatmap "blur radius" to account for error
4. Show confidence score to users
5. Combine with mouse data for better insights
6. Offer paid API integration for higher accuracy needs
```

### Challenge 2: High-Volume Event Data
```
Problem: 30fps eye tracking = 1800 events/minute/user

Solutions:
1. Client-side batching (send every 500ms or 100 events)
2. Compress event payloads (delta encoding)
3. Use TimescaleDB or ClickHouse for time-series data
4. Downsample data for storage (keep every 3rd point)
5. Process in background jobs, not real-time
6. Archive raw data, keep aggregated heatmaps
```

### Challenge 3: Cross-Browser Webcam Access
```
Problem: Webcam APIs behave differently across browsers

Solutions:
1. Feature detection before enabling eye tracking
2. Fallback to mouse-only mode gracefully
3. Test on Chrome, Firefox, Safari, Edge
4. Provide clear browser recommendations
5. Mobile: mouse/touch tracking only (no webcam)
```

### Challenge 4: Tester Quality Control
```
Problem: Some testers may not engage genuinely

Solutions:
1. Calibration accuracy threshold (reject poor calibration)
2. Minimum session duration requirement
3. Attention checks (did they look at key areas?)
4. Flag sessions with no mouse movement
5. Quality score per tester (for marketplace)
6. Allow asset owner to exclude bad sessions
```

### Challenge 5: Screenshot Consistency
```
Problem: URLs render differently across browsers/devices

Solutions:
1. Use Browsershot with consistent viewport
2. Offer device preview options (desktop/mobile/tablet)
3. Cache screenshots with version control
4. Allow manual upload if screenshot fails
```

### Challenge 6: Real-time Heatmap Rendering
```
Problem: Canvas performance with large images + many data points

Solutions:
1. Use Web Workers for heatmap calculations
2. Implement tile-based rendering
3. Cache rendered heatmaps as images
4. Use WebGL via heatmap.js or Konva
5. Progressive loading for large datasets
```

### Challenge 7: Privacy & Consent
```
Problem: Webcam data is sensitive

Solutions:
1. Clear consent flow before camera access
2. No video recording - only coordinate data
3. GDPR-compliant data handling
4. Allow testers to delete their data
5. Transparent privacy policy
6. Option for anonymous testing
```

### Challenge 8: API Rate Limits & Costs
```
Problem: AI API costs can escalate

Solutions:
1. Cache AI analysis results
2. Implement credit system
3. Queue batch processing during off-peak
4. Use AI sparingly (once per asset, not per session)
5. Offer AI as optional add-on
```

---

## Monetization Strategy

### Pricing Tiers
```
Free Tier:
- 2 assets/month
- Self-testing only (no external testers)
- Mouse tracking only (no eye tracking)
- Basic heatmaps
- No AI analysis
- Watermarked exports

Starter ($49/month):
- 10 assets/month
- 50 tester sessions/month (shareable links)
- Eye tracking + mouse tracking
- All heatmap types
- AI predictions
- PDF export
- 2 team members

Pro ($149/month):
- 50 assets/month
- 250 tester sessions/month
- Session replay
- Full AI analysis + recommendations
- White-label reports
- 10 team members
- API access
- Priority processing

Agency ($349/month):
- Unlimited assets
- 1000 tester sessions/month
- Client workspaces
- Custom branding
- Unlimited team members
- Dedicated support
- Tester marketplace access (future)
- API access
```

### Additional Revenue
```
- Session pack top-ups ($20 for 100 sessions)
- Tester marketplace fees (take 20% of tester payments)
- One-time detailed audits (human expert + AI)
- Custom integrations
- Training/consultation
- Enterprise contracts with SLA
```

### Tester Marketplace (Future Feature)
```
Model:
- Asset owners pay per tester session
- Testers earn per completed session
- Platform takes 20% fee

Tester Earnings:
- Basic session (mouse only): $0.50
- Full session (eye + mouse): $1.00
- With survey: +$0.25
- Demographic targeting: +$0.50

Quality Incentives:
- High quality score bonus
- Repeat tester bonus
- Fast completion bonus
```

---

## Success Metrics

### Product Metrics
```
- Assets analyzed per day
- Average analysis time
- Heatmap accuracy (validated against real data)
- Report completion rate
- User retention (monthly)
```

### Business Metrics
```
- MRR growth
- Customer acquisition cost
- Lifetime value
- Churn rate
- Feature adoption rates
```

---

## Risk Mitigation

| Risk | Likelihood | Impact | Mitigation |
|------|------------|--------|------------|
| Eye tracking accuracy issues | High | High | Clear accuracy disclaimers, mouse fallback, paid API option |
| Tester recruitment difficulty | Medium | High | Self-testing mode, shareable links, future marketplace |
| High-volume data costs | Medium | Medium | Aggressive data compression, downsampling, tiered storage |
| Privacy concerns | Medium | High | No video storage, GDPR compliance, transparent consent |
| Browser compatibility | Medium | Medium | Feature detection, graceful degradation, browser recommendations |
| Competition from Hotjar/Crazy Egg | High | Medium | Real eye tracking (unique), Malaysian market focus, agency features |
| Technical complexity delays | High | Medium | MVP-first (mouse only), add eye tracking in phase 2 |
| AI costs exceed revenue | Low | Medium | AI is optional add-on, cache results, credit system |
| User adoption challenges | Medium | Medium | Free tier, great onboarding, case studies with real data |

---

## Next Steps for Claude Code

When continuing in Claude Code, start with:

1. **Initialize Project**
   ```bash
   laravel new asset-feedback-platform
   cd asset-feedback-platform
   composer require laravel/jetstream inertiajs/inertia-laravel
   php artisan jetstream:install inertia --teams
   npm install @inertiajs/vue3 vue konva vue-konva heatmap.js
   ```

2. **First Task**: Set up database migrations for `assets`, `tests`, `test_sessions`, and basic event tables.

3. **Second Task**: Create `AssetService` with upload and thumbnail generation.

4. **Third Task**: Build basic asset gallery UI with Inertia.

5. **Fourth Task**: Implement mouse tracking composable and event capture.

6. **Fifth Task**: Add WebGazer.js integration for eye tracking.

---

## Key Libraries & References

### WebGazer.js Implementation Details

```javascript
// useEyeTracking.js composable structure
import { ref, onMounted, onUnmounted } from 'vue'

export function useEyeTracking() {
  const isCalibrated = ref(false)
  const isTracking = ref(false)
  const gazeData = ref([])
  const calibrationAccuracy = ref(0)
  
  let webgazer = null
  
  async function initialize() {
    // Load WebGazer
    webgazer = await import('webgazer')
    
    webgazer
      .setGazeListener((data, timestamp) => {
        if (data) {
          gazeData.value.push({
            x: data.x / window.innerWidth,  // Normalize to 0-1
            y: data.y / window.innerHeight,
            timestamp: timestamp,
            confidence: webgazer.getCurrentPrediction()?.confidence || 0
          })
        }
      })
      .setRegression('ridge')  // or 'weightedRidge', 'threadedRidge'
      .setTracker('TFFacemesh')  // More accurate than 'clmtrackr'
  }
  
  async function startCalibration() {
    await webgazer.begin()
    // Calibration points will be clicked by user
  }
  
  function addCalibrationPoint(x, y) {
    // Called when user clicks calibration dot
    webgazer.recordScreenPosition(x, y)
  }
  
  function startTracking() {
    isTracking.value = true
    webgazer.resume()
  }
  
  function stopTracking() {
    isTracking.value = false
    webgazer.pause()
    return gazeData.value
  }
  
  function cleanup() {
    webgazer.end()
  }
  
  return {
    isCalibrated,
    isTracking,
    gazeData,
    calibrationAccuracy,
    initialize,
    startCalibration,
    addCalibrationPoint,
    startTracking,
    stopTracking,
    cleanup
  }
}
```

```javascript
// Calibration component pattern
CalibrationPoints = [
  { x: 10, y: 10 },   // Top-left
  { x: 50, y: 10 },   // Top-center
  { x: 90, y: 10 },   // Top-right
  { x: 10, y: 50 },   // Middle-left
  { x: 50, y: 50 },   // Center
  { x: 90, y: 50 },   // Middle-right
  { x: 10, y: 90 },   // Bottom-left
  { x: 50, y: 90 },   // Bottom-center
  { x: 90, y: 90 },   // Bottom-right
]

// User must click each point while looking at it
// 5 clicks per point for accuracy
// Total calibration time: ~30-45 seconds
```

```php
// Laravel: Batch event ingestion endpoint
// POST /t/{token}/session/events

public function storeEvents(Request $request, string $token)
{
    $validated = $request->validate([
        'session_id' => 'required|uuid',
        'events' => 'required|array|max:500',
        'events.*.type' => 'required|in:gaze,mouse,click,scroll',
        'events.*.x' => 'required|numeric|between:0,1',
        'events.*.y' => 'required|numeric|between:0,1',
        'events.*.timestamp' => 'required|integer',
    ]);
    
    // Queue for batch processing
    ProcessTrackingBatch::dispatch(
        $validated['session_id'],
        $validated['events']
    );
    
    return response()->json(['received' => count($validated['events'])]);
}
```

### Eye Tracking
- [WebGazer.js](https://webgazer.cs.brown.edu/) - Open source webcam eye tracking
- [WebGazer GitHub](https://github.com/brownhci/WebGazer)
- [GazeRecorder](https://gazerecorder.com/) - Commercial alternative
- [RealEye](https://www.realeye.io/) - Commercial API

### Heatmap Visualization
- [heatmap.js](https://www.patrick-wied.at/static/heatmapjs/) - Lightweight heatmap library
- [Konva.js](https://konvajs.org/) - Canvas framework
- [simpleheat](https://github.com/mourner/simpleheat) - Minimal heatmap

### Mouse Tracking
- [rrweb](https://www.rrweb.io/) - Session recording/replay
- [Clarity](https://clarity.microsoft.com/) - Microsoft's free tracking (reference)

### Laravel Packages
- [Spatie Media Library](https://spatie.be/docs/laravel-medialibrary)
- [Laravel Horizon](https://laravel.com/docs/horizon)
- [Browsershot](https://github.com/spatie/browsershot) - Screenshots

### Data Storage
- [TimescaleDB](https://www.timescale.com/) - Time-series PostgreSQL
- [ClickHouse](https://clickhouse.com/) - Analytics database

### Competitors to Study
- [Hotjar](https://www.hotjar.com/) - Heatmaps + recordings
- [Crazy Egg](https://www.crazyegg.com/) - Heatmaps
- [FullStory](https://www.fullstory.com/) - Session replay
- [Attention Insight](https://attentioninsight.com/) - AI eye tracking
- [EyeQuant](https://www.eyequant.com/) - AI attention prediction