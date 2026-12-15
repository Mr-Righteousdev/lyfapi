<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $owner = config('lifeos.owner');

        if (blank($owner['email']) || blank($owner['password'])) {
            throw new \RuntimeException('Set OWNER_EMAIL and OWNER_PASSWORD in .env before seeding.');
        }

        User::updateOrCreate(
            ['email' => $owner['email']],
            ['name' => $owner['name'] ?: 'Owner', 'password' => $owner['password']],
        );

        // M-01 defaults. Icons are Material icon names; colours are calm, the UI picks final tones.
        $categories = [
            'Food' => ['restaurant', '#C2562F'],
            'Transport' => ['directions_bus', '#3D6B8C'],
            'Data/Airtime' => ['wifi', '#6B5B95'],
            'Rent' => ['home', '#8C6D3D'],
            'Utilities' => ['bolt', '#B08A2E'],
            'Church' => ['church', '#5E7D5A'],
            'Family' => ['family_restroom', '#A8566B'],
            'Personal' => ['person', '#5C6670'],
        ];

        foreach ($categories as $name => [$icon, $color]) {
            Category::firstOrCreate(['name' => $name, 'type' => 'expense'], ['icon' => $icon, 'color' => $color]);
        }

        Account::firstOrCreate(['name' => 'Cash'], ['type' => 'cash']);
    }
}
