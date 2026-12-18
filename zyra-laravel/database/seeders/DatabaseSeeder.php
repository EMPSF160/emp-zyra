<?php

namespace Database\Seeders;

use App\Models\PortalUser;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        PortalUser::firstOrCreate(
            ['username' => 'maari'],
            [
                'role' => 'MD',
                'password_plain' => 'maari01',
                'full_name' => 'MD Admin',
            ]
        );
    }
}
