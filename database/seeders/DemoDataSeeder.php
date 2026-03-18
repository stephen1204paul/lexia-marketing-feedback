<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\EyeTrackingEvent;
use App\Models\MouseEvent;
use App\Models\Team;
use App\Models\Test;
use App\Models\TestSession;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Creating demo user and team...');

        // Create or get demo user
        $user = User::firstOrCreate(
            ['email' => 'demo@example.com'],
            [
                'name' => 'Demo User',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        $this->command->info('✓ User ready: demo@example.com / password');

        // Get or create personal team
        $team = $user->ownedTeams()->first();
        if (! $team) {
            $team = Team::forceCreate([
                'user_id' => $user->id,
                'name' => explode(' ', $user->name, 2)[0]."'s Team",
                'personal_team' => true,
            ]);
        }

        $user->current_team_id = $team->id;
        $user->save();

        $this->command->info('✓ Team created: '.$team->name);

        // Create sample assets
        $this->command->info('Creating sample assets...');

        $assets = [
            [
                'name' => 'Homepage Hero Section',
                'type' => 'image',
                'status' => 'analyzed',
            ],
            [
                'name' => 'Product Landing Page',
                'type' => 'image',
                'status' => 'pending',
            ],
            [
                'name' => 'Email Campaign Banner',
                'type' => 'image',
                'status' => 'analyzed',
            ],
        ];

        $createdAssets = [];
        foreach ($assets as $assetData) {
            $asset = Asset::create([
                'team_id' => $team->id,
                'user_id' => $user->id,
                'name' => $assetData['name'],
                'type' => $assetData['type'],
                'status' => $assetData['status'],
                'file_path' => 'demo/asset-'.uniqid().'.png',
                'thumbnail_path' => 'demo/thumb-'.uniqid().'.png',
                'metadata' => [
                    'width' => 1920,
                    'height' => 1080,
                    'size' => rand(100000, 500000),
                ],
            ]);
            $createdAssets[] = $asset;
        }

        $this->command->info('✓ Created '.count($createdAssets).' sample assets');

        // Create tests for assets
        $this->command->info('Creating tests...');

        foreach ($createdAssets as $index => $asset) {
            // Create test
            $test = Test::create([
                'asset_id' => $asset->id,
                'team_id' => $team->id,
                'name' => $asset->name.' - User Test',
                'description' => 'Testing user engagement and attention patterns for '.$asset->name,
                'status' => $index === 0 ? 'active' : 'draft',
                'target_testers' => 10,
                'settings' => [
                    'duration' => 60,
                    'eye_tracking_required' => $index === 0,
                    'survey_questions' => [],
                ],
                'expires_at' => now()->addDays(7),
            ]);

            // Create completed sessions for the first test
            if ($index === 0) {
                $this->createTestSessions($test);
            }
        }

        $this->command->info('✓ Created tests with sample data');

        $this->command->newLine();
        $this->command->info('✅ Demo data created successfully!');
        $this->command->newLine();
        $this->command->info('Login credentials:');
        $this->command->info('  Email: demo@example.com');
        $this->command->info('  Password: password');
        $this->command->newLine();
    }

    /**
     * Create test sessions with tracking data
     */
    private function createTestSessions(Test $test): void
    {
        // Create 3 completed sessions
        for ($i = 0; $i < 3; $i++) {
            $session = TestSession::create([
                'test_id' => $test->id,
                'tester_token' => \Str::random(64),
                'status' => 'completed',
                'device_info' => [
                    'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)',
                    'screen_width' => 1920,
                    'screen_height' => 1080,
                ],
                'calibration_accuracy' => 0.75 + (rand(0, 20) / 100),
                'started_at' => now()->subHours(rand(1, 24)),
                'completed_at' => now()->subHours(rand(1, 24))->addMinutes(1),
                'duration_ms' => 60000 + rand(-5000, 5000),
            ]);

            // Add mouse tracking events
            $this->createMouseEvents($session);

            // Add eye tracking events for some sessions
            if ($test->settings['eye_tracking_required'] && $i < 2) {
                $this->createEyeTrackingEvents($session);
            }
        }
    }

    /**
     * Create realistic mouse tracking events
     */
    private function createMouseEvents(TestSession $session): void
    {
        $events = [];
        $timestamp = 0;

        // Simulate natural mouse movement patterns
        for ($i = 0; $i < 200; $i++) {
            $timestamp += rand(50, 200);

            // Create hotspots (areas of interest)
            if ($i < 50) {
                // Top section
                $x = 0.3 + (rand(-10, 10) / 100);
                $y = 0.2 + (rand(-5, 5) / 100);
            } elseif ($i < 100) {
                // Middle CTA area
                $x = 0.5 + (rand(-15, 15) / 100);
                $y = 0.5 + (rand(-10, 10) / 100);
            } else {
                // Bottom section
                $x = 0.4 + (rand(-20, 20) / 100);
                $y = 0.7 + (rand(-15, 15) / 100);
            }

            $events[] = [
                'session_id' => $session->id,
                'event_type' => 'move',
                'x' => max(0, min(1, $x)),
                'y' => max(0, min(1, $y)),
                'timestamp_ms' => $timestamp,
                'metadata' => null,
            ];
        }

        // Add some clicks
        $clickPositions = [
            ['x' => 0.5, 'y' => 0.5],  // Center CTA
            ['x' => 0.3, 'y' => 0.2],  // Top left
            ['x' => 0.7, 'y' => 0.6],  // Right side
        ];

        foreach ($clickPositions as $pos) {
            $events[] = [
                'session_id' => $session->id,
                'event_type' => 'click',
                'x' => $pos['x'],
                'y' => $pos['y'],
                'timestamp_ms' => rand(10000, 50000),
                'metadata' => json_encode(['button' => 0]),
            ];
        }

        MouseEvent::insert($events);
    }

    /**
     * Create realistic eye tracking events
     */
    private function createEyeTrackingEvents(TestSession $session): void
    {
        $events = [];
        $timestamp = 0;

        // Simulate natural eye gaze patterns
        for ($i = 0; $i < 300; $i++) {
            $timestamp += rand(30, 50); // ~30fps

            // Create fixation points
            if ($i < 80) {
                // Headline area
                $x = 0.35 + (rand(-8, 8) / 100);
                $y = 0.15 + (rand(-5, 5) / 100);
            } elseif ($i < 160) {
                // Image/visual area
                $x = 0.6 + (rand(-12, 12) / 100);
                $y = 0.4 + (rand(-10, 10) / 100);
            } elseif ($i < 240) {
                // CTA button
                $x = 0.5 + (rand(-5, 5) / 100);
                $y = 0.55 + (rand(-3, 3) / 100);
            } else {
                // Footer/bottom
                $x = 0.4 + (rand(-15, 15) / 100);
                $y = 0.8 + (rand(-10, 10) / 100);
            }

            $events[] = [
                'session_id' => $session->id,
                'x' => max(0, min(1, $x)),
                'y' => max(0, min(1, $y)),
                'timestamp_ms' => $timestamp,
                'fixation' => $i % 10 === 0, // Some are fixations
                'confidence' => 0.6 + (rand(0, 30) / 100),
            ];
        }

        EyeTrackingEvent::insert($events);
    }
}
