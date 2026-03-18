<?php

namespace App\Console\Commands;

use App\Models\EyeFixation;
use App\Models\TestSession;
use App\Services\GazeAnalysisService;
use Illuminate\Console\Command;

class ProcessGazeFixations extends Command
{
    protected $signature = 'gaze:process
                            {--test=* : Process sessions for specific test ID(s)}
                            {--session=* : Process specific session ID(s)}
                            {--force : Reprocess sessions that already have fixations}
                            {--dry-run : Show what would be processed without making changes}';

    protected $description = 'Compute eye fixations from gaze data for test sessions';

    public function handle(GazeAnalysisService $gazeService): int
    {
        $testIds = $this->option('test');
        $sessionIds = $this->option('session');
        $force = $this->option('force');
        $dryRun = $this->option('dry-run');

        $query = TestSession::query()
            ->whereHas('eyeTrackingEvents')
            ->where('status', 'completed');

        if (! empty($sessionIds)) {
            $query->whereIn('id', $sessionIds);
        } elseif (! empty($testIds)) {
            $query->whereIn('test_id', $testIds);
        }

        if (! $force) {
            $query->whereDoesntHave('fixations');
        }

        $sessions = $query->get();

        if ($sessions->isEmpty()) {
            $this->info('No sessions to process.');

            return self::SUCCESS;
        }

        $this->info(sprintf(
            '%s %d session(s)...',
            $dryRun ? 'Would process' : 'Processing',
            $sessions->count()
        ));

        if ($dryRun) {
            $this->table(
                ['Session ID', 'Test ID', 'Eye Events', 'Existing Fixations'],
                $sessions->map(fn ($s) => [
                    $s->id,
                    $s->test_id,
                    $s->eyeTrackingEvents()->count(),
                    EyeFixation::where('session_id', $s->id)->count(),
                ])
            );

            return self::SUCCESS;
        }

        $bar = $this->output->createProgressBar($sessions->count());
        $bar->start();

        $totalFixations = 0;
        $processedCount = 0;
        $errors = [];

        foreach ($sessions as $session) {
            try {
                $fixations = $gazeService->computeFixationsForSession($session->id);
                $totalFixations += count($fixations);
                $processedCount++;
            } catch (\Throwable $e) {
                $errors[] = [
                    'session_id' => $session->id,
                    'error' => $e->getMessage(),
                ];
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $this->info("Processed {$processedCount} session(s), created {$totalFixations} fixation(s).");

        if (! empty($errors)) {
            $this->warn('Errors encountered:');
            $this->table(['Session ID', 'Error'], $errors);

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
