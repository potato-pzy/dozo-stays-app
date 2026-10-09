<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        Setting::set('site_name', 'Dozo Stays');
        Setting::set('country_code', 'IN');
        Setting::set('locale', 'en');
        Setting::set('currency', 'INR');
        Setting::set('supported_currencies', ['INR']);
        Setting::set('timezone', 'Asia/Kolkata');
        Setting::set('lease_id_prefix', 'LSX');
        Setting::set('invoice_id_prefix', 'INV');
    }
}
