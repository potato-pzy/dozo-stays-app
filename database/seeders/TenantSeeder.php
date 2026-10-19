<?php

namespace Database\Seeders;

use App\Models\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TenantSeeder extends Seeder
{
    public function run(): void
    {
        $tenants = [
            ['name' => 'Aarav Sharma', 'phone' => '+919812340001', 'id_card_number' => '100000000001'],
            ['name' => 'Diya Patel', 'phone' => '+919812340002', 'id_card_number' => '100000000002'],
            ['name' => 'Arjun Mehta', 'phone' => '+919812340003', 'id_card_number' => '100000000003'],
            ['name' => 'Ananya Iyer', 'phone' => '+919812340004', 'id_card_number' => '100000000004'],
            ['name' => 'Rohan Verma', 'phone' => '+919812340005', 'id_card_number' => '100000000005'],
            ['name' => 'Priya Nair', 'phone' => '+919812340006', 'id_card_number' => '100000000006'],
            ['name' => 'Vikram Singh', 'phone' => '+919812340007', 'id_card_number' => '100000000007'],
            ['name' => 'Kavya Reddy', 'phone' => '+919812340008', 'id_card_number' => '100000000008'],
            ['name' => 'Ritu Saxena', 'phone' => '+919812340009', 'id_card_number' => '100000000009'],
            ['name' => 'Neha Gupta', 'phone' => '+919812340010', 'id_card_number' => '100000000010'],
            ['name' => 'Suresh Menon', 'phone' => '+919812340011', 'id_card_number' => '100000000011'],
            ['name' => 'Farhan Khan', 'phone' => '+919812340012', 'id_card_number' => '100000000012'],
            ['name' => 'Divya Krishnan', 'phone' => '+919812340013', 'id_card_number' => '100000000013'],
            ['name' => 'Manoj Tiwari', 'phone' => '+919812340014', 'id_card_number' => '100000000014'],
            ['name' => 'Lakshmi Venkat', 'phone' => '+919812340015', 'id_card_number' => '100000000015'],
            ['name' => 'Aditya Rao', 'phone' => '+919812340016', 'id_card_number' => '100000000016'],
            ['name' => 'Sneha Kulkarni', 'phone' => '+919812340017', 'id_card_number' => '100000000017'],
            ['name' => 'Karan Malhotra', 'phone' => '+919812340018', 'id_card_number' => '100000000018'],
            ['name' => 'Pooja Desai', 'phone' => '+919812340019', 'id_card_number' => '100000000019'],
            ['name' => 'Rahul Joshi', 'phone' => '+919812340020', 'id_card_number' => '100000000020'],
        ];

        foreach ($tenants as $data) {
            Tenant::firstOrCreate(
                ['id_card_number' => $data['id_card_number']],
                $data,
            );
        }

        DB::statement("UPDATE tenants SET is_active = false WHERE id_card_number = '100000000012'");
        DB::statement("UPDATE tenants SET is_active = false WHERE id_card_number = '100000000015'");
    }
}
