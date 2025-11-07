<?php

namespace App\Console\Commands;

use App\Models\OrganizationWallet;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MigrateCreatorWalletsToOrganizations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'wallet:migrate-creators
                            {--dry-run : Run without making changes}
                            {--force : Skip confirmation prompt}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Migrate creator user wallets to organization wallets';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dryRun = $this->option('dry-run');
        $force = $this->option('force');

        $this->info('🔄 Creator Wallet Migration to Organizations');
        $this->newLine();

        // Find all creators with wallet balances
        $creators = User::where('user_type', 'CREATOR')
            ->whereHas('wallet', function ($q): void {
                $q->where('balance', '>', 0);
            })
            ->with(['wallet', 'creatorProfile.organization'])
            ->get();

        if ($creators->isEmpty()) {
            $this->info('✅ No creator wallets with balance found. Nothing to migrate.');

            return Command::SUCCESS;
        }

        $this->info("Found {$creators->count()} creator(s) with wallet balance:");
        $this->newLine();

        // Display summary
        $totalBalance = 0;
        $table = [];

        foreach ($creators as $creator) {
            $balance = $creator->wallet->balance ?? 0;
            $totalBalance += $balance;

            $table[] = [
                $creator->name,
                $creator->email,
                $creator->creatorProfile?->organization?->name ?? 'NO ORG',
                'NPR ' . number_format($balance, 2),
            ];
        }

        $this->table(
            ['Creator Name', 'Email', 'Organization', 'Wallet Balance'],
            $table
        );

        $this->newLine();
        $this->info('💰 Total balance to migrate: NPR ' . number_format($totalBalance, 2));
        $this->newLine();

        if ($dryRun) {
            $this->warn('🏃 DRY RUN MODE - No changes will be made');

            return Command::SUCCESS;
        }

        // Confirmation prompt
        if (!$force) {
            if (!$this->confirm('Do you want to proceed with the migration?', false)) {
                $this->warn('❌ Migration cancelled');

                return Command::FAILURE;
            }
        }

        $this->newLine();
        $this->info('🚀 Starting migration...');
        $this->newLine();

        $successCount = 0;
        $errorCount = 0;
        $skippedCount = 0;

        $progressBar = $this->output->createProgressBar($creators->count());
        $progressBar->start();

        foreach ($creators as $creator) {
            try {
                $result = $this->migrateCreatorWallet($creator);

                if ($result === 'success') {
                    $successCount++;
                } elseif ($result === 'skipped') {
                    $skippedCount++;
                }
            } catch (\Exception $e) {
                $errorCount++;
                $this->newLine();
                $this->error("❌ Failed to migrate {$creator->email}: {$e->getMessage()}");
                $this->newLine();
            }

            $progressBar->advance();
        }

        $progressBar->finish();
        $this->newLine(2);

        // Summary
        $this->info('✅ Migration completed!');
        $this->newLine();
        $this->info("✔ Successfully migrated: {$successCount}");
        $this->info("⊘ Skipped (no org): {$skippedCount}");
        $this->info("✖ Errors: {$errorCount}");
        $this->newLine();

        // Verification
        $this->info('🔍 Running verification...');
        $this->verify();

        return Command::SUCCESS;
    }

    /**
     * Migrate a single creator's wallet balance.
     */
    private function migrateCreatorWallet(User $creator): string
    {
        $userWallet = $creator->wallet;

        if (!$userWallet || $userWallet->balance <= 0) {
            return 'skipped';
        }

        // Get creator's organization
        $creatorProfile = $creator->creatorProfile;
        if (!$creatorProfile || !$creatorProfile->organization_id) {
            $this->newLine();
            $this->warn("⚠ Skipping {$creator->email} - No organization found");

            return 'skipped';
        }

        return DB::transaction(function () use ($creator, $userWallet, $creatorProfile) {
            // Get or create organization wallet
            $orgWallet = OrganizationWallet::getOrCreate($creatorProfile->organization_id);

            $balance = $userWallet->balance;

            // Transfer balance to organization wallet
            $orgWallet->credit(
                $balance,
                "Migrated from user wallet (User: {$creator->name})",
                User::class,
                $creator->id,
                [
                    'migration'               => true,
                    'original_user_wallet_id' => $userWallet->id,
                    'user_email'              => $creator->email,
                    'migrated_at'             => now()->toIso8601String(),
                ]
            );

            // Zero out user wallet (don't delete, keep for history)
            $userWallet->debit(
                $balance,
                'Balance migrated to organization wallet',
                OrganizationWallet::class,
                $orgWallet->id,
                [
                    'migration'                 => true,
                    'destination_org_wallet_id' => $orgWallet->id,
                    'organization_name'         => $creatorProfile->organization->name,
                ]
            );

            return 'success';
        });
    }

    /**
     * Verify migration integrity.
     */
    private function verify(): void
    {
        // Check for any creator wallets still with balance
        $remainingBalance = Wallet::whereHas('user', function ($q): void {
            $q->where('user_type', 'CREATOR');
        })->where('balance', '>', 0)->sum('balance');

        if ($remainingBalance > 0) {
            $this->warn('⚠ Warning: NPR ' . number_format($remainingBalance, 2) . ' still in creator user wallets');
        } else {
            $this->info('✅ All creator user wallets have zero balance');
        }

        // Check organization wallet balances
        $orgWalletBalance = OrganizationWallet::whereHas('organization.creatorProfile')
            ->sum('balance');

        $this->info('✅ Total organization wallet balance: NPR ' . number_format($orgWalletBalance, 2));
    }
}
