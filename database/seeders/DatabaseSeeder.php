<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * This seeder runs essential CollabVista plans and features.
     * For test data (creators, brands, collaborations), run manually:
     * php artisan db:seed --class=CollabVistaSeeder
     */
    public function run(): void
    {
        // Seed CollabVista plans and features
        $this->call(CollabVistaFeaturesSeeder::class);
        $this->call(CollabVistaPlansSeeder::class);

        // Optional: Clean up old boilerplate features if migrating from boilerplate
        // (This is safe to run multiple times - it's idempotent)
        $this->call(CleanupBoilerplateFeaturesSeeder::class);

        // CollabVistaSeeder intentionally NOT included here
        // Run it manually when you need test data:
        // php artisan db:seed --class=CollabVistaSeeder
    }
}
