<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     * Idempotente: puede re-ejecutarse sin duplicar registros.
     */
    public function run(): void
    {
        DB::transaction(function () {
            $this->call([
                UserSeeder::class,
                CategorySeeder::class,
                TldSeeder::class,
                HostingPlanSeeder::class,
                VpsPlanSeeder::class,
                DedicatedServerSeeder::class,
                WebdevPackageSeeder::class,
                SoftwareSystemSeeder::class,
                ReviewSeeder::class,
                DemoOrderSeeder::class,
            ]);
        });
    }
}
