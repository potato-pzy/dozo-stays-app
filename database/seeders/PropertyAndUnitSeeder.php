<?php

namespace Database\Seeders;

use App\Enums\UnitStatus;
use App\Models\City;
use App\Models\Property;
use App\Models\Region;
use App\Models\Unit;
use App\Models\UnitRate;
use App\Models\UnitType;
use App\Models\UnitTypeRate;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PropertyAndUnitSeeder extends Seeder
{
    private const NAMESPACE = 'ope-184-demo';

    private array $properties = [
        [
            'name' => 'Greenview Residency',
            'address' => '10, 4th Cross, Koramangala',
            'region_name' => 'Karnataka',
            'city_name' => 'Bengaluru',
            'postal_code' => '560034',
            'phone' => '+919812340011',
            'description' => 'Comfortable PG in the heart of the city with easy access to tech parks and colleges.',
        ],
        [
            'name' => 'Lotus Heights PG',
            'address' => '25, Linking Road, Bandra West',
            'region_name' => 'Maharashtra',
            'city_name' => 'Mumbai',
            'postal_code' => '400050',
            'phone' => '+919812340012',
            'description' => 'Premium PG with full amenities, AC, WiFi, and power backup included.',
        ],
        [
            'name' => 'Palm Grove Stay',
            'address' => '7, Road No. 12, Banjara Hills',
            'region_name' => 'Telangana',
            'city_name' => 'Hyderabad',
            'postal_code' => '500034',
            'phone' => '+919812340013',
            'description' => 'Green, peaceful stay ideal for working professionals and students.',
        ],
        [
            'name' => 'Lakeview Homes',
            'address' => '33, 5th Avenue, Anna Nagar',
            'region_name' => 'Tamil Nadu',
            'city_name' => 'Chennai',
            'postal_code' => '600040',
            'phone' => '+919812340014',
            'description' => 'Well-connected PG near colleges, safe and comfortable living.',
        ],
        [
            'name' => 'Sunrise Nest',
            'address' => '15, FC Road, Shivajinagar',
            'region_name' => 'Maharashtra',
            'city_name' => 'Pune',
            'postal_code' => '411005',
            'phone' => '+919812340015',
            'description' => 'Modern PG with lounge and common areas.',
        ],
        [
            'name' => 'Peacock Residency',
            'address' => '5A, Patel Nagar',
            'region_name' => 'Delhi',
            'city_name' => 'New Delhi',
            'postal_code' => '110008',
            'phone' => '+919812340016',
            'description' => 'Minimalist new PG near the metro and business district.',
        ],
        [
            'name' => 'Mango Tree House',
            'address' => '88, CG Road',
            'region_name' => 'Gujarat',
            'city_name' => 'Ahmedabad',
            'postal_code' => '380009',
            'phone' => '+919812340017',
            'description' => 'Premium fully-furnished rooms with attached washrooms.',
        ],
        [
            'name' => 'Riverbend Stay',
            'address' => '12, Park Street',
            'region_name' => 'West Bengal',
            'city_name' => 'Kolkata',
            'postal_code' => '700016',
            'phone' => '+919812340018',
            'description' => 'Comfortable stay close to business and shopping hubs.',
        ],
        [
            'name' => 'Hillcrest PG',
            'address' => '3, MI Road',
            'region_name' => 'Rajasthan',
            'city_name' => 'Jaipur',
            'postal_code' => '302001',
            'phone' => '+919812340019',
            'description' => 'Family-run PG with homely food and large parking.',
        ],
        [
            'name' => 'Orchid Enclave',
            'address' => '20, Marine Drive',
            'region_name' => 'Kerala',
            'city_name' => 'Kochi',
            'postal_code' => '682031',
            'phone' => '+919812340020',
            'description' => 'PG with a sea view in a prime location.',
        ],
    ];

    private array $unitTemplates = [
        [
            'prefix' => 'A',
            'count' => 4,
            'floor' => 1,
            'capacity' => 1,
            'unit_type' => 'Single Sharing',
            'unit_type_description' => 'Private single-occupancy room with shared kitchen and WiFi.',
            'rates' => [
                ['billing_interval' => 1, 'billing_unit' => 'month', 'amount' => '8000.00', 'currency' => 'INR'],
                ['billing_interval' => 1, 'billing_unit' => 'year', 'amount' => '80000.00', 'currency' => 'INR'],
            ],
        ],
        [
            'prefix' => 'B',
            'count' => 4,
            'floor' => 2,
            'capacity' => 3,
            'unit_type' => 'Triple Sharing',
            'unit_type_description' => 'Shared triple-occupancy room with AC, WiFi, and power backup.',
            'rates' => [
                ['billing_interval' => 1, 'billing_unit' => 'month', 'amount' => '9500.00', 'currency' => 'INR'],
                ['billing_interval' => 3, 'billing_unit' => 'month', 'amount' => '26000.00', 'currency' => 'INR'],
            ],
        ],
        [
            'prefix' => 'C',
            'count' => 4,
            'floor' => 3,
            'capacity' => 1,
            'unit_type' => 'Deluxe Single',
            'unit_type_description' => 'Premium single room on the top floor with attached washroom.',
            'rates' => [
                ['billing_interval' => 1, 'billing_unit' => 'month', 'amount' => '11500.00', 'currency' => 'INR'],
                ['billing_interval' => 1, 'billing_unit' => 'week', 'amount' => '3200.00', 'currency' => 'INR'],
            ],
        ],
    ];

    public function run(): void
    {
        $now = now();

        DB::transaction(function () use ($now): void {
            foreach ($this->properties as $data) {
                $region = Region::query()
                    ->where('country_code', 'IN')
                    ->where('name', $data['region_name'])
                    ->firstOrFail();
                $city = City::query()
                    ->where('region_id', $region->id)
                    ->where('name', $data['city_name'])
                    ->firstOrFail();

                $property = $this->upsertProperty($data, $region->id, $city->id);

                foreach ($this->unitTemplates as $template) {
                    $unitType = $this->upsertUnitType($property, $template);

                    foreach ($template['rates'] as $rate) {
                        $this->upsertUnitTypeRate($unitType, $rate, $now);
                    }

                    for ($index = 1; $index <= $template['count']; $index++) {
                        $unit = $this->upsertUnit($property, $unitType, $template, $index);

                        foreach ($template['rates'] as $rate) {
                            $this->upsertRate($unit, $rate, $now);
                        }
                    }
                }
            }
        });
    }

    /**
     * @param  array{name: string, address: string, region_name: string, city_name: string, postal_code: string, phone: string, description: string}  $data
     */
    private function upsertProperty(array $data, int $regionId, int $cityId): Property
    {
        $slug = self::NAMESPACE.'-'.str($data['name'])->slug();
        $property = Property::withTrashed()->firstOrNew(['slug' => $slug]);

        if ($property->trashed()) {
            $property->restoreQuietly();
        }

        $property->forceFill([
            'name' => $data['name'],
            'type' => 'boarding_house',
            'slug' => $slug,
            'address' => $data['address'],
            'region_id' => $regionId,
            'city_id' => $cityId,
            'postal_code' => $data['postal_code'],
            'phone' => $data['phone'],
            'description' => $data['description'],
            'is_active' => true,
            'is_published' => true,
            'public_slug' => $slug,
        ])->saveQuietly();

        return $property->refresh();
    }

    /**
     * @param  array{prefix: string, count: int, floor: int, capacity: int, unit_type: string, unit_type_description: string, rates: array<int, array{billing_interval: int, billing_unit: string, amount: string, currency: string}>}  $template
     */
    private function upsertUnitType(Property $property, array $template): UnitType
    {
        $unitType = UnitType::withTrashed()->firstOrNew([
            'property_id' => $property->id,
            'name' => $template['unit_type'],
        ]);

        if ($unitType->trashed()) {
            $unitType->restoreQuietly();
        }

        $unitType->forceFill([
            'property_id' => $property->id,
            'name' => $template['unit_type'],
            'description' => $template['unit_type_description'],
            'bedrooms' => 1,
            'bathrooms' => 1,
            'size_sqm' => 16 + ($template['capacity'] * 6),
            'furnishing' => 'semi-furnished',
            'is_active' => true,
            'is_published' => true,
            'public_slug' => str($template['unit_type'])->slug(),
        ])->saveQuietly();

        return $unitType->refresh();
    }

    /**
     * @param  array{prefix: string, count: int, floor: int, capacity: int, unit_type: string, unit_type_description: string, rates: array<int, array{billing_interval: int, billing_unit: string, amount: string, currency: string}>}  $template
     */
    private function upsertUnit(Property $property, UnitType $unitType, array $template, int $index): Unit
    {
        $name = $template['prefix'].$index;
        $unit = Unit::withTrashed()->firstOrNew([
            'property_id' => $property->id,
            'name' => $name,
        ]);

        if ($unit->trashed()) {
            $unit->restoreQuietly();
        }

        $status = $unit->leases()->active()->exists()
            ? UnitStatus::Occupied
            : UnitStatus::Available;

        $unit->forceFill([
            'property_id' => $property->id,
            'unit_type_id' => $unitType->id,
            'name' => $name,
            'slug' => self::NAMESPACE.'-'.str($property->slug.'-'.$name)->slug(),
            'floor' => (string) $template['floor'],
            'size_sqm' => 16 + ($index * 2),
            'capacity' => $template['capacity'],
            'status' => $status,
            'notes' => 'Dozo Stays demonstration unit.',
        ])->saveQuietly();

        return $unit->refresh();
    }

    /**
     * @param  array{billing_interval: int, billing_unit: string, amount: string, currency: string}  $rateData
     */
    private function upsertUnitTypeRate(UnitType $unitType, array $rateData, CarbonInterface $now): UnitTypeRate
    {
        $rate = UnitTypeRate::query()->firstOrNew([
            'unit_type_id' => $unitType->id,
            'billing_interval' => $rateData['billing_interval'],
            'billing_unit' => $rateData['billing_unit'],
            'currency' => $rateData['currency'],
        ]);

        $rate->forceFill([
            'unit_type_id' => $unitType->id,
            'billing_interval' => $rateData['billing_interval'],
            'billing_unit' => $rateData['billing_unit'],
            'amount' => $rateData['amount'],
            'currency' => $rateData['currency'],
            'is_active' => true,
            'effective_from' => $now->copy()->startOfMonth()->toDateString(),
            'effective_until' => null,
        ])->saveQuietly();

        return $rate->refresh();
    }

    /**
     * @param  array{billing_interval: int, billing_unit: string, amount: string, currency: string}  $rateData
     */
    private function upsertRate(Unit $unit, array $rateData, CarbonInterface $now): UnitRate
    {
        $rate = UnitRate::query()->firstOrNew([
            'unit_id' => $unit->id,
            'billing_interval' => $rateData['billing_interval'],
            'billing_unit' => $rateData['billing_unit'],
            'currency' => $rateData['currency'],
        ]);

        $rate->forceFill([
            'unit_id' => $unit->id,
            'billing_interval' => $rateData['billing_interval'],
            'billing_unit' => $rateData['billing_unit'],
            'amount' => $rateData['amount'],
            'currency' => $rateData['currency'],
            'is_active' => true,
            'effective_from' => $now->copy()->startOfMonth()->toDateString(),
            'effective_until' => null,
        ])->saveQuietly();

        return $rate->refresh();
    }
}
