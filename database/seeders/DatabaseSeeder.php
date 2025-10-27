<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * This seeder only runs essential data (plans, features).
     * For test data (creators, brands, collaborations), run manually:
     * php artisan db:seed --class=CollabVistaSeeder
     */
    public function run(): void
    {
        // Seed plans first (required for subscription system)
        $this->call(PlanSeeder::class);
        $this->call(PlanFeaturesSeeder::class);

        // CollabVistaSeeder intentionally NOT included here
        // Run it manually when you need test data:
        // php artisan db:seed --class=CollabVistaSeeder
    }
}
