<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * What a clean install needs and nothing more: roles, the amenity catalog,
 * settings, regions and cities, and the owner login. No demo properties,
 * tenants, leases or invoices.
 */
class BaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleAndPermissionSeeder::class,
            AmenityCatalogSeeder::class,
            SettingSeeder::class,
            RegionAndCitySeeder::class,
            OwnerSeeder::class,
        ]);
    }
}
