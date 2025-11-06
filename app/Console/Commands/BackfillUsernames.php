<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\UsernameService;
use Illuminate\Console\Command;

class BackfillUsernames extends Command
{
    protected $signature = 'users:backfill-usernames {--dry-run : Run without making changes}';

    protected $description = 'Generate usernames for existing users without one';

    public function __construct(private UsernameService $usernameService)
    {
        parent::__construct();
    }

    public function handle()
    {
        $dryRun = $this->option('dry-run');

        $users = User::whereNull('username')->get();
        $count = $users->count();

        if ($count === 0) {
            $this->info('All users already have usernames!');

            return 0;
        }

        $this->info("Found {$count} users without usernames");

        if ($dryRun) {
            $this->warn('DRY RUN MODE - No changes will be made');
        }

        $bar = $this->output->createProgressBar($count);
        $bar->start();

        $success = 0;
        $failed = 0;

        foreach ($users as $user) {
            try {
                $username = $this->usernameService->generateUsername($user->name);

                if ($dryRun) {
                    $this->newLine();
                    $this->line("Would generate: {$user->name} -> @{$username}");
                } else {
                    $this->usernameService->updateUsername(
                        $user,
                        $username,
                        'system',
                        null
                    );
                    $success++;
                }
            } catch (\Exception $e) {
                $this->newLine();
                $this->error("Failed for user {$user->id}: " . $e->getMessage());
                $failed++;
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        if ($dryRun) {
            $this->info("DRY RUN: Would have generated {$count} usernames");
        } else {
            $this->info("Successfully generated {$success} usernames");
            if ($failed > 0) {
                $this->warn("Failed to generate {$failed} usernames");
            }
        }

        return 0;
    }
}
