<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            MasterKategoriSeeder::class,
            TataNaskahSeeder::class,
            KlasifikasiAngkaSeeder::class,
            PermissionSeeder::class,
            UserSeeder::class,
            UnitSeeder::class,
            ANRISeeder::class,
            ManualBookSeeder::class,
            TemplateSuratSeeder::class,
            DummyKalenderSeeder::class,
        ]);

        // Display Info
        $this->command->info('✅ Database seeded!');
        $this->command->table(
            ['Role', 'Username', 'Password'],
            [
                ['Super Admin', 'superadmin', 'password'],
                ['Admin', 'admin', 'password'],
                ['User (Dirut)', 'dirut', 'password'],
            ]
        );
    }
}
