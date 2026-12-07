<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            UserEmailTemplateSeeder::class,
            MasterDataSeeder::class,
            LetterTemplateSeeder::class,
            ActivityCompletionSeeder::class,
            MagangSeeder::class,
            ApplicantSeeder::class,
            ApplicationSeeder::class,
        ]);
    }
}
